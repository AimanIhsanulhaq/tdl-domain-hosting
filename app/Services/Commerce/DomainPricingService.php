<?php

namespace App\Services\Commerce;

use App\Services\DynadotService;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class DomainPricingService
{
    public function __construct(
        private readonly DynadotService $dynadot,
        private readonly CurrencyConverter $converter,
    ) {}

    public function quote(string $domain): array
    {
        $domain = strtolower(trim($domain));

        return $this->quotes([$domain])[$domain];
    }

    public function quotes(array $domains): array
    {
        if (config('commerce.currency') !== 'PKR') {
            throw new RuntimeException(
                'Unsupported commerce currency.'
            );
        }

        $rate = $this->converter->usdToPkrRate();

        $results = $this->dynadot->freshQuotes($domains);

        $quotes = [];

        foreach ($results as $domain => $result) {
            if (($result['available'] ?? false) !== true) {
                throw ValidationException::withMessages([
                    'domain' => "{$domain} is no longer available.",
                ]);
            }

            if (($result['pricing_available'] ?? false) !== true) {
                throw ValidationException::withMessages([
                    'domain' => "Pricing is unavailable for {$domain}.",
                ]);
            }

            if (
                ($result['currency'] ?? null) !== 'USD' ||
                ($result['provider_currency'] ?? null) !== 'USD'
            ) {
                throw new RuntimeException(
                    'Unexpected registrar currency.'
                );
            }

            $registrationUsd = $this->converter->toMinorUnits(
                (string) $result['registration_price']
            );

            $renewalUsd = $this->converter->toMinorUnits(
                (string) $result['renewal_price']
            );

            $providerCost = $this->converter->toMinorUnits(
                (string) $result['provider_registration_cost']
            );

            $registrationPkr = $this->converter
                ->convertUsdToPkr($registrationUsd);

            $renewalPkr = $this->converter
                ->convertUsdToPkr($renewalUsd);

            if ($registrationPkr <= 0 || $renewalPkr <= 0) {
                throw new RuntimeException(
                    'Invalid domain selling price.'
                );
            }

            $quotes[$domain] = [
                'domain_name' => $domain,
                'currency' => 'PKR',
                'period_months' => 12,

                'unit_price_minor' => $registrationPkr,
                'renewal_price_minor' => $renewalPkr,

                'provider' => 'dynadot',
                'provider_currency' => 'USD',
                'provider_cost_minor' => $providerCost,

                'exchange_rate' => $rate,
                'registration_usd_minor' => $registrationUsd,
                'renewal_usd_minor' => $renewalUsd,

                'price_checked_at' => now(),
            ];
        }

        return $quotes;
    }
}