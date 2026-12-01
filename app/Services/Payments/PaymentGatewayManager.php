<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentGatewayException;

class PaymentGatewayManager
{
    public function defaultGateway(): string
    {
        $gateway = config('payments.default');

        if (! is_string($gateway) || $gateway === '') {
            throw new PaymentGatewayException(
                'No default payment gateway is configured.'
            );
        }

        return $gateway;
    }

    public function gateway(?string $name = null): PaymentGateway
    {
        $name ??= $this->defaultGateway();

        $configuration = config('payments.gateways', []);

        $gateway = $configuration[$name] ?? null;

        if (! is_array($gateway)) {
            throw new PaymentGatewayException(
                'The requested payment gateway is not supported.'
            );
        }

        if (! ($gateway['enabled'] ?? false)) {
            throw new PaymentGatewayException(
                'The requested payment gateway is disabled.'
            );
        }

        $driver = $gateway['driver'] ?? null;

        if (
            ! is_string($driver) ||
            ! is_subclass_of($driver, PaymentGateway::class)
        ) {
            throw new PaymentGatewayException(
                'The payment gateway driver is invalid.'
            );
        }

        return app($driver);
    }

    public function availableGateways(
        ?string $currency = null
    ): array {
        $available = [];

        foreach (config('payments.gateways', []) as $name => $gateway) {
            if (! ($gateway['enabled'] ?? false)) {
                continue;
            }

            if (
                $currency !== null &&
                ! in_array(
                    strtoupper($currency),
                    $gateway['currencies'] ?? [],
                    true
                )
            ) {
                continue;
            }

            $available[] = $name;
        }

        return $available;
    }
}