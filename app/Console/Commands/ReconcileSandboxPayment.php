<?php

namespace App\Console\Commands;

use App\Enums\CommerceEnvironment;
use App\Models\Order;
use App\Services\Payments\PaymentReconciliationService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ReconcileSandboxPayment extends Command
{
    protected $signature = 'domnex:reconcile-payment {order : The order UUID}';
    protected $description = 'Verify an existing sandbox payment without charging or fulfilling the order';

    public function handle(PaymentReconciliationService $reconciliation): int
    {
        $uuid = $this->argument('order');
        if (! is_string($uuid) || ! Str::isUuid($uuid)) {
            $this->error('Provide a valid order UUID.');
            return self::FAILURE;
        }

        $order = Order::query()->where('uuid', $uuid)
            ->where('environment', CommerceEnvironment::Sandbox->value)->first();
        if (! $order) {
            $this->error('Sandbox order not found.');
            return self::FAILURE;
        }

        $result = $reconciliation->reconcile($order->id);
        $this->line('Reconciliation result: '.$result);

        return in_array($result, ['verified', 'already_paid'], true)
            ? self::SUCCESS
            : self::FAILURE;
    }
}
