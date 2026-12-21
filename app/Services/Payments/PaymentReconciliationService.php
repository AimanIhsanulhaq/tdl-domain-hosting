<?php

namespace App\Services\Payments;

use App\Enums\CommerceEnvironment;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Confirm existing hosted payments; never create a charge or fulfill an order.
 */
class PaymentReconciliationService
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
        private readonly AuditLogger $audit,
    ) {}

    public function reconcile(int $orderId, ?User $actor = null): string
    {
        $order = Order::query()->findOrFail($orderId);

        // Null actor is reserved for trusted internal/console callers.
        if ($actor !== null) {
            abort_unless(
                $actor->hasRole('customer')
                && ! $actor->hasAnyRole(['super-admin', 'admin', 'support-staff'])
                && $actor->account_status === 'active'
                && $actor->hasVerifiedEmail()
                && $actor->can('orders.view-own')
                && $actor->can('payments.view-own'),
                403
            );
            abort_unless($order->user_id === $actor->id, 404);
        }

        if (! $this->sandboxEnabled() || $order->environment !== CommerceEnvironment::Sandbox) {
            return 'ineligible';
        }

        // Shared lock prevents overlapping lookups; the DB transaction below
        // remains the authority for idempotent financial state transitions.
        try {
            return Cache::lock('domnex:reconcile-order:'.$orderId, 120)
                ->get(fn (): string => $this->verify($orderId, $actor?->id))
                ?: 'busy';
        } catch (Throwable $exception) {
            // Do not log exception messages, provider bodies or financial identifiers.
            Log::warning('Sandbox payment reconciliation could not be completed.', [
                'order_id' => $orderId,
                'exception_class' => $exception::class,
            ]);
            return 'verification_failed';
        }
    }

    private function verify(int $orderId, ?int $actorId): string
    {
        $order = Order::query()->findOrFail($orderId);

        // This release has one payment attempt per order. Multiple attempts
        // require explicit allocation/retry reconciliation, not an assumption.
        $payments = $order->payments()->limit(2)->get();
        if ($payments->count() !== 1) {
            return 'ineligible';
        }

        $payment = $payments->first();

        if ($this->isRecordedPaid($order, $payment)) {
            return 'already_paid';
        }

        if (! $this->isEligible($order, $payment)) {
            return 'ineligible';
        }

        if (! is_string($payment->provider_reference) || blank($payment->provider_reference)) {
            return 'no_reference';
        }

        $expected = $this->identity($order, $payment);

        // A GET-only verification against the stored gateway and tracker,
        // outside any SQL transaction. No amounts or references from the browser.
        $result = $this->gateways->gateway($payment->gateway)->verifyPayment([
            'reference' => $payment->reference,
            'provider_reference' => $payment->provider_reference,
            'amount_minor' => $payment->amount_minor,
            'currency' => $payment->currency,
        ]);

        $this->assertMatchingResult($result, $expected);

        if (($result['status'] ?? null) !== 'paid') {
            if (($result['payment_verified'] ?? null) !== false) {
                throw new \RuntimeException('Inconsistent verification result.');
            }

            // Preserve the financial state for any unpaid, cancelled, refunded,
            // disputed or unknown outcome. Never permit a replacement payment
            // merely because this verification returned a non-captured outcome.
            return $this->recordUnconfirmed($expected, $result, $actorId);
        }

        $financial = $this->verifiedFinancialDetails($result, $expected);

        return DB::transaction(function () use ($expected, $result, $financial, $actorId): string {
            $order = Order::query()->whereKey($expected['order_id'])->lockForUpdate()->firstOrFail();
            $payment = Payment::query()->whereKey($expected['payment_id'])->lockForUpdate()->firstOrFail();

            if ($this->isRecordedPaid($order, $payment)) {
                return 'already_paid';
            }

            if (! $this->stillMatches($order, $payment, $expected)) {
                return 'ineligible';
            }

            $recordedAt = now();

            // provider_transaction_id is the unique provider capture identifier.
            // The existing gateway/environment/transaction unique constraint is
            // a second line of defense against crediting a capture twice.
            $payment->forceFill([
                'provider_transaction_id' => $financial['capture_reference'],
                'provider_status' => $result['provider_status'],
                'status' => PaymentStatus::Paid,
                'captured_amount_minor' => $financial['captured_amount_minor'],
                'fee_minor' => $financial['fee_amount_minor'],
                'tax_minor' => $financial['tax_amount_minor'],
                'net_amount_minor' => $financial['net_amount_minor'],
                'payment_method' => $this->safePaymentMethod($result['payment_method'] ?? null),
                'verification_details' => [
                    'environment' => 'sandbox',
                    'status' => 'paid',
                    'provider_status' => $result['provider_status'],
                    'details_verified' => true,
                    'payment_verified' => true,
                    'financial_details' => $financial,
                    'recorded_at' => $recordedAt->toIso8601String(),
                ],
                'failure_code' => null,
                'verified_at' => $recordedAt,
                'paid_at' => $recordedAt,
            ])->save();

            $order->forceFill([
                'status' => OrderStatus::Paid,
                'paid_at' => $recordedAt,
            ])->save();

            $this->audit->log('payment.verified', 'Sandbox payment capture verified.', $payment, [
                'order_id' => $order->id,
                'gateway' => $payment->gateway,
                'environment' => 'sandbox',
                'amount_minor' => $payment->amount_minor,
                'currency' => $payment->currency,
            ], $actorId);

            $this->audit->log('order.paid', 'Sandbox order payment verified.', $order, [
                'payment_id' => $payment->id,
                'environment' => 'sandbox',
                'total_minor' => $order->total_minor,
                'currency' => $order->currency,
            ], $actorId);

            // No registrar operation or fulfillment dispatch in this release.
            return 'verified';
        });
    }

    private function recordUnconfirmed(array $expected, array $result, ?int $actorId): string
    {
        return DB::transaction(function () use ($expected, $result, $actorId): string {
            $order = Order::query()->whereKey($expected['order_id'])->lockForUpdate()->firstOrFail();
            $payment = Payment::query()->whereKey($expected['payment_id'])->lockForUpdate()->firstOrFail();

            if ($this->isRecordedPaid($order, $payment)) {
                return 'already_paid';
            }

            if (! $this->stillMatches($order, $payment, $expected)) {
                return 'ineligible';
            }

            // Record only sanitized provider state. Do not alter monetary facts
            // or mark the order cancelled/failed automatically.
            $previous = $payment->verification_details['status'] ?? null;
            if ($payment->provider_status !== $result['provider_status'] || $previous !== $result['status']) {
                $payment->forceFill([
                    'provider_status' => $result['provider_status'],
                    'verification_details' => [
                        'environment' => 'sandbox',
                        'status' => $result['status'],
                        'provider_status' => $result['provider_status'],
                        'details_verified' => true,
                        'payment_verified' => false,
                        'checked_at' => now()->toIso8601String(),
                    ],
                ])->save();

                $this->audit->log('payment.verification_unconfirmed', 'Sandbox provider did not confirm a captured payment.', $payment, [
                    'order_id' => $order->id,
                    'gateway' => $payment->gateway,
                    'provider_status' => $result['provider_status'],
                    'normalized_status' => $result['status'],
                ], $actorId);
            }

            return 'unconfirmed';
        });
    }

    private function sandboxEnabled(): bool
    {
        return config('commerce.environment') === 'sandbox'
            && config('services.safepay.environment') === 'sandbox';
    }

    private function isRecordedPaid(Order $order, Payment $payment): bool
    {
        return $order->environment === CommerceEnvironment::Sandbox
            && $payment->environment === CommerceEnvironment::Sandbox
            && $payment->order_id === $order->id
            && $order->status === OrderStatus::Paid
            && $payment->status === PaymentStatus::Paid
            && $order->paid_at !== null
            && $payment->verified_at !== null
            && $payment->paid_at !== null
            && $payment->captured_amount_minor === $payment->amount_minor
            && $payment->amount_minor === $order->total_minor
            && $payment->currency === $order->currency
            && $payment->amount_minor > 0
            && filled($payment->provider_transaction_id);
    }

    private function isEligible(Order $order, Payment $payment): bool
    {
        return $this->sandboxEnabled()
            && $order->environment === CommerceEnvironment::Sandbox
            && $payment->environment === CommerceEnvironment::Sandbox
            && $payment->order_id === $order->id
            && $payment->gateway === 'safepay'
            && $order->status === OrderStatus::PaymentProcessing
            && in_array($payment->status, [
                PaymentStatus::Pending,
                PaymentStatus::Processing,
                PaymentStatus::CompletedUnconfirmed,
                PaymentStatus::Unknown,
            ], true)
            && $order->paid_at === null
            && $payment->paid_at === null
            && $payment->verified_at === null
            && $payment->captured_amount_minor === null
            && $payment->provider_transaction_id === null
            && $payment->refunded_amount_minor === 0
            && $order->currency === 'PKR'
            && $payment->currency === $order->currency
            && $order->total_minor > 0
            && $payment->amount_minor === $order->total_minor;
    }

    private function identity(Order $order, Payment $payment): array
    {
        return [
            'order_id' => $order->id,
            'payment_id' => $payment->id,
            'user_id' => $order->user_id,
            'gateway' => $payment->gateway,
            'reference' => $payment->reference,
            'provider_reference' => $payment->provider_reference,
            'amount_minor' => $payment->amount_minor,
            'currency' => $payment->currency,
            'environment' => $payment->environment->value,
        ];
    }

    private function stillMatches(Order $order, Payment $payment, array $expected): bool
    {
        return $this->isEligible($order, $payment)
            && $order->payments()->count() === 1
            && $this->identity($order, $payment) === $expected;
    }

    private function assertMatchingResult(array $result, array $expected): void
    {
        foreach (['gateway', 'reference', 'provider_reference', 'amount_minor', 'currency', 'environment'] as $field) {
            if (($result[$field] ?? null) !== $expected[$field]) {
                throw new \RuntimeException('Provider verification does not match the recorded payment.');
            }
        }

        if (
            ($result['details_verified'] ?? null) !== true
            || ! is_string($result['provider_status'] ?? null)
            || ! preg_match('/^[A-Za-z0-9_.:-]{1,100}$/D', $result['provider_status'])
            || ! is_string($result['status'] ?? null)
            || PaymentStatus::tryFrom($result['status']) === null
        ) {
            throw new \RuntimeException('Invalid normalized verification result.');
        }
    }

    private function verifiedFinancialDetails(array $result, array $expected): array
    {
        // The gateway adapter has already checked the provider-specific
        // captured state. This layer checks the normalized financial contract.
        $financial = $result['financial_details'] ?? null;

        if (
            ($result['payment_verified'] ?? null) !== true
            || ! is_array($financial)
            || ($financial['captured_amount_minor'] ?? null) !== $expected['amount_minor']
            || ($financial['balance_amount_minor'] ?? null) !== $expected['amount_minor']
            || ($financial['currency'] ?? null) !== $expected['currency']
        ) {
            throw new \RuntimeException('Full captured payment could not be confirmed.');
        }

        foreach (['charge_reference', 'capture_reference'] as $field) {
            if (! is_string($financial[$field] ?? null) || blank($financial[$field]) || strlen($financial[$field]) > 150) {
                throw new \RuntimeException('Required capture identifiers are missing.');
            }
        }

        $safe = [
            'charge_reference' => $financial['charge_reference'],
            'capture_reference' => $financial['capture_reference'],
            'captured_amount_minor' => $financial['captured_amount_minor'],
            'balance_amount_minor' => $financial['balance_amount_minor'],
            'currency' => $financial['currency'],
        ];

        foreach (['fee_amount_minor', 'tax_amount_minor', 'net_amount_minor'] as $field) {
            $value = $financial[$field] ?? null;
            if ($value !== null && (! is_int($value) || $value < 0)) {
                throw new \RuntimeException('Invalid financial amount.');
            }
            $safe[$field] = $value;
        }

        return $safe;
    }

    private function safePaymentMethod(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^[a-zA-Z0-9_-]{1,50}$/D', $value)
            ? $value
            : null;
    }
}
