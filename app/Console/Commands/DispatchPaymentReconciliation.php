<?php

namespace App\Console\Commands;

use App\Jobs\ProcessSafepayWebhookEvent;
use App\Jobs\ReconcilePendingSandboxPayment;
use App\Services\Payments\PaymentAutomationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class DispatchPaymentReconciliation extends Command
{
    protected $signature = 'domnex:dispatch-payment-reconciliation';

    protected $description = 'Dispatch due sandbox payment webhooks and payment reconciliations';

    public function handle(PaymentAutomationService $automation): int
    {
        if (! $automation->enabled()) {
            $this->info('Sandbox payment automation is disabled.');

            return self::SUCCESS;
        }

        // The V1 uses durable database queues on local and shared hosting.
        // Never silently run external API calls inside the scheduler process.
        if (config('queue.default') !== 'database'
            || (int) config('queue.connections.database.retry_after') <= 75) {
            $this->error('Payment automation requires the database queue with retry_after greater than 75 seconds.');

            return self::FAILURE;
        }

        try {
            $webhooks = $automation->dueWebhooks()
                ->orderBy('received_at')
                ->orderBy('id')
                ->limit(PaymentAutomationService::BATCH_SIZE)
                ->pluck('id');

            $payments = $automation->duePayments()
                ->orderBy('created_at')
                ->orderBy('id')
                ->limit(PaymentAutomationService::BATCH_SIZE)
                ->pluck('id');

            foreach ($webhooks as $id) {
                ProcessSafepayWebhookEvent::dispatch((int) $id)->onQueue('payments');
            }

            foreach ($payments as $id) {
                ReconcilePendingSandboxPayment::dispatch((int) $id)->onQueue('payments');
            }

            $this->info(sprintf(
                'Due candidates: %d webhook(s), %d payment(s). Duplicate queued jobs are suppressed.',
                $webhooks->count(), $payments->count()
            ));

            return self::SUCCESS;
        } catch (Throwable $exception) {
            Log::warning('Payment automation dispatch failed.', [
                'exception_class' => $exception::class,
            ]);
            $this->error('Could not dispatch all payment work. Unresolved records remain available for the next run.');

            return self::FAILURE;
        }
    }
}
