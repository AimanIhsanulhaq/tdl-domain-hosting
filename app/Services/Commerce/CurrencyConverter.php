<?php

namespace App\Services\Commerce;

use InvalidArgumentException;
use RuntimeException;

class CurrencyConverter
{
    public function usdToPkrRate(): string
    {
        $rate = config('commerce.pricing.usd_to_pkr_rate');

        if (
            ! is_string($rate) &&
            ! is_int($rate)
        ) {
            throw new RuntimeException(
                'Commerce exchange rate is not configured.'
            );
        }

        $rate = (string) $rate;

        if (
            ! preg_match('/^\d{1,4}(\.\d{1,6})?$/D', $rate) ||
            bccomp($rate, '0', 6) <= 0
        ) {
            throw new RuntimeException(
                'Invalid commerce exchange rate.'
            );
        }

        return $rate;
    }

    public function toMinorUnits(string $amount): int
    {
        if (
            ! preg_match('/^\d{1,9}(\.\d{1,2})?$/D', $amount)
        ) {
            throw new InvalidArgumentException(
                'Invalid monetary amount.'
            );
        }

        return (int) bcmul($amount, '100', 0);
    }

    public function convertUsdToPkr(
        int $amountMinor
    ): int {
        if ($amountMinor < 0 || $amountMinor > 99999999999) {
            throw new InvalidArgumentException(
                'Invalid conversion amount.'
            );
        }

        $converted = bcmul(
            (string) $amountMinor,
            $this->usdToPkrRate(),
            6
        );

        return (int) bcadd($converted, '0.5', 0);
    }
}