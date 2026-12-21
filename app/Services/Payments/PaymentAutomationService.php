<?php

namespace App\Services\Payments;

use App\Enums\CommerceEnvironment;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Durable inbox + periodic reconciliation. Only the reconciliation service
 * can change financial state, after independent provider verification.
 */
class PaymentAutomationService
{
    private const MAX_ATTEMPTS = 8;

    private const LEASE_MINUTES = 5;

    public const BATCH_SIZE = 20;

    public function __construct(
        private readonly PaymentReconciliationService $reconciliation,
    ) {}

    public function enabled(): bool
    {
        return config('payment_automation.enabled') === true
            && config('commerce.environment') === 'sandbox'
            && config('services.safepay.environment') === 'sandbox'
            && config('payments.gateways.safepay.enabled') === true;
    }

    public function dueWebhooks(): Builder
    {
        return PaymentWebhookEvent::query()
            ->where('gateway', 'safepay')
            ->where('environment', CommerceEnvironment::Sandbox->value)
            ->whereIn('status', ['pending', 'retrying', 'processing'])
            ->where(function (Builder $query): void {
                $query->whereNull('next_attempt_at')
                    ->orWhere('next_attempt_at', '<=', now());
            });
    }

    public function duePayments(): Builder
    {
        return Payment::query()
            ->where('gateway', 'safepay')
            ->where('environment', CommerceEnvironment::Sandbox->value)
            ->whereIn('status', [
                PaymentStatus::Pending->value,
                PaymentStatus::Processing->value,
                PaymentStatus::CompletedUnconfirmed->value,
                PaymentStatus::Unknown->value,
            ])
            ->whereNotNull('provider_reference')
            ->where('provider_reference', '!=', '')
            ->where('created_at', '<=', now()->subMinute())
            ->whereHas('order', function (Builder $query): void {
                $query->where('environment', CommerceEnvironment::Sandbox->value)
                    ->where('status', OrderStatus::PaymentProcessing->value);
            })
            ->where(function (Builder $query): void {
                $query->whereNull('reconciliation_result')
                    ->orWhereNotIn('reconciliation_result', [
                        'verified', 'already_paid', 'needs_review',
                    ]);
            })
            ->where(function (Builder $query): void {
                $query->whereNull('reconciliation_next_at')
                    ->orWhere('reconciliation_next_at', '<=', now());
            });
    }

    public function processWebhook(int $eventId): void
    {
        if (! $this->enabled()) {
            return;
        }

        // Claim briefly under a database lock. The persisted lease allows a
        // crashed worker's event to be discovered again by the scheduler.
        $attempt = DB::transaction(function () use ($eventId): ?int {
            $event = $this->dueWebhooks()->whereKey($eventId)->lockForUpdate()->first();
            if ($event === null) {
                return null;
            }

            if ((int) $event->attempts >= self::MAX_ATTEMPTS) {
                $this->writeWebhook($eventId, (int) $event->attempts, [
                    'status' => 'needs_review',
                    'last_error' => 'attempts_exhausted',
                    'next_attempt_at' => null,
                    'processed_at' => now(),
                ], false);

                return null;
            }

            $attempt = (int) $event->attempts + 1;
            PaymentWebhookEvent::query()->whereKey($eventId)->update([
                'attempts' => $attempt,
                'status' => 'processing',
                'next_attempt_at' => now()->addMinutes(self::LEASE_MINUTES),
                'last_error' => null,
                'processed_at' => null,
            ]);

            return $attempt;
        });

        if ($attempt === null) {
            return;
        }

        try {
            // This table is a trusted inbox populated by the existing
            // signature-verifying controller. Never accept a public job payload.
            $event = PaymentWebhookEvent::query()->findOrFail($eventId);
            $payload = json_decode($event->payload, true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($payload)) {
                $this->finishWebhook($eventId, $attempt, 'needs_review', 'invalid_payload');

                return;
            }

            $merchant = $payload['merchant_api_key'] ?? null;
            $expectedMerchant = config('services.safepay.api_key');

            if (! is_string($merchant) || ! is_string($expectedMerchant)
                || $expectedMerchant === '' || ! hash_equals($expectedMerchant, $merchant)) {
                $this->finishWebhook($eventId, $attempt, 'needs_review', 'merchant_mismatch');

                return;
            }

            $type = $payload['type'] ?? null;
            if (! is_string($type) || $type === '' || strlen($type) > 150
                || (filled($event->event_type) && $event->event_type !== $type)) {
                $this->finishWebhook($eventId, $attempt, 'needs_review', 'invalid_event_type');

                return;
            }

            // Only the documented capture notification can request verification.
            // Refund/dispute/void events are preserved for a human review.
            if ($type !== 'payment.succeeded') {
                $financialChange = preg_match('/refund|disput|chargeback|revers|void/i', $type) === 1;
                $this->finishWebhook(
                    $eventId, $attempt,
                    $financialChange ? 'needs_review' : 'ignored',
                    $financialChange ? 'financial_change_requires_review' : 'unsupported_event_type'
                );

                return;
            }

            if (($payload['version'] ?? null) !== '2.0.0') {
                $this->finishWebhook($eventId, $attempt, 'needs_review', 'unsupported_event_version');

                return;
            }

            $tracker = data_get($payload, 'data.tracker');
            if (! is_string($tracker) || strlen($tracker) > 150
                || ! preg_match('/^track_[a-zA-Z0-9-]+$/D', $tracker)
                || (filled($event->provider_reference) && $event->provider_reference !== $tracker)) {
                $this->finishWebhook($eventId, $attempt, 'needs_review', 'invalid_tracker');

                return;
            }

            $this->writeWebhook($eventId, $attempt, [
                'event_type' => $type,
                'provider_reference' => $tracker,
            ]);

            // Correlate on the stored provider tracker, never on an untrusted
            // customer, payment amount or browser-provided order identifier.
            $matches = Payment::query()
                ->where('gateway', 'safepay')
                ->where('environment', CommerceEnvironment::Sandbox->value)
                ->where('provider_reference', $tracker)
                ->limit(2)->get(['id', 'order_id', 'reference', 'provider_reference']);

            if ($matches->count() > 1) {
                $this->finishWebhook($eventId, $attempt, 'needs_review', 'ambiguous_tracker');

                return;
            }

            $payment = $matches->first();

            if ($payment === null || $payment->provider_reference !== $tracker) {
                // A callback may arrive before checkout saves its tracker.
                $this->finishWebhook($eventId, $attempt, 'retrying', 'payment_not_found');

                return;
            }

            $reference = data_get($payload, 'data.metadata.order_id');
            if ($reference !== null && $reference !== $payment->reference) {
                $this->finishWebhook($eventId, $attempt, 'needs_review', 'reference_mismatch');

                return;
            }

            $result = $this->reconciliation->reconcile((int) $payment->order_id);

            if (in_array($result, ['verified', 'already_paid'], true)) {
                $this->finishWebhook($eventId, $attempt, 'processed', null);
            } elseif ($result === 'ineligible') {
                $this->finishWebhook($eventId, $attempt, 'needs_review', 'ineligible');
            } else {
                $this->finishWebhook($eventId, $attempt, 'retrying', $this->retryCode($result));
            }
        } catch (Throwable $exception) {
            // Exceptions may contain provider credentials or request bodies.
            Log::warning('Payment inbox processing failed.', [
                'webhook_event_id' => $eventId,
                'exception_class' => $exception::class,
            ]);
            $this->finishWebhook($eventId, $attempt, 'retrying', 'processing_exception');
        }
    }

    public function reconcilePendingPayment(int $paymentId): void
    {
        if (! $this->enabled()) {
            return;
        }

        $claim = DB::transaction(function () use ($paymentId): ?array {
            $payment = $this->duePayments()->whereKey($paymentId)->lockForUpdate()->first();
            if ($payment === null) {
                return null;
            }

            $attempts = (int) $payment->reconciliation_attempts;
            if ($attempts >= self::MAX_ATTEMPTS) {
                Payment::query()->whereKey($paymentId)->update([
                    'reconciliation_result' => 'needs_review',
                    'reconciliation_next_at' => null,
                ]);

                return null;
            }

            $attempt = $attempts + 1;
            Payment::query()->whereKey($paymentId)->update([
                'reconciliation_attempts' => $attempt,
                'reconciliation_result' => 'processing',
                'reconciliation_next_at' => now()->addMinutes(self::LEASE_MINUTES),
            ]);

            return ['order_id' => (int) $payment->order_id, 'attempt' => $attempt];
        });

        if ($claim === null) {
            return;
        }

        try {
            $result = $this->reconciliation->reconcile($claim['order_id']);
        } catch (Throwable $exception) {
            Log::warning('Scheduled payment reconciliation failed.', [
                'payment_id' => $paymentId,
                'exception_class' => $exception::class,
            ]);
            $result = 'verification_failed';
        }

        $attempt = $claim['attempt'];
        $terminal = in_array($result, ['verified', 'already_paid', 'ineligible'], true);
        $result = match (true) {
            in_array($result, ['verified', 'already_paid'], true) => $result,
            $terminal || $attempt >= self::MAX_ATTEMPTS => 'needs_review',
            default => $this->retryCode($result),
        };
        $terminal = in_array($result, ['verified', 'already_paid', 'needs_review'], true);

        // Conditional update prevents an expired lease's former owner from
        // overwriting a newer attempt. Only operational metadata is updated.
        Payment::query()
            ->whereKey($paymentId)
            ->where('reconciliation_attempts', $attempt)
            ->where('reconciliation_result', 'processing')
            ->update([
                'reconciliation_result' => $result,
                'reconciliation_next_at' => $terminal ? null : $this->nextAttempt($attempt),
            ]);
    }

    private function retryCode(string $result): string
    {
        return in_array($result, ['busy', 'unconfirmed', 'no_reference', 'verification_failed'], true)
            ? $result
            : 'unexpected_result';
    }

    private function nextAttempt(int $attempt): \Carbon\CarbonInterface
    {
        $minutes = [1, 2, 5, 10, 20, 30, 60];

        return now()->addMinutes($minutes[min(max(0, $attempt - 1), count($minutes) - 1)]);
    }

    private function finishWebhook(int $eventId, int $attempt, string $status, ?string $reason): void
    {
        if ($status === 'retrying' && $attempt >= self::MAX_ATTEMPTS) {
            $status = 'needs_review';
        }

        $retry = $status === 'retrying';

        $this->writeWebhook($eventId, $attempt, [
            'status' => $status,
            'last_error' => $reason,
            'next_attempt_at' => $retry ? $this->nextAttempt($attempt) : null,
            'processed_at' => $retry ? null : now(),
        ]);
    }

    private function writeWebhook(int $eventId, int $attempt, array $values, bool $requireProcessing = true): void
    {
        PaymentWebhookEvent::query()
            ->whereKey($eventId)
            ->where('attempts', $attempt)
            ->when($requireProcessing, fn (Builder $query) => $query->where('status', 'processing'))
            ->update($values);
    }
}
