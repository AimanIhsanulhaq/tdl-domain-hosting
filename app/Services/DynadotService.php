<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class DynadotService
{
    private const API_URL = 'https://api.dynadot.com/api3.json';

    private const CACHE_MINUTES = 5;

    /**
     * Extensions shown in domain search suggestions.
     */
    public function getExtensions(): array
    {
        return [
            'com',
            'net',
            'org',
            'tech',
            'io',
            'ai',
            'info',
            'us',
            'live',
            'co',
        ];
    }

    /**
     * Build domain suggestions for a search term.
     */
    public function buildDomains(
        string $domainName,
        ?string $requestedExtension = null
    ): array {
        $domainName = strtolower(trim($domainName));
        $domainName = preg_replace('/\.[a-z]{2,}$/i', '', $domainName) ?? $domainName;

        if (! preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $domainName)) {
            throw new \InvalidArgumentException(
                'Enter a valid domain name without spaces or special characters.'
            );
        }

        $extensions = $this->getExtensions();

        if ($requestedExtension !== null) {
            $requestedExtension = strtolower(ltrim(trim($requestedExtension), '.'));

            if (! preg_match('/^[a-z0-9-]{2,63}$/', $requestedExtension)) {
                throw new \InvalidArgumentException(
                    'The requested domain extension is invalid.'
                );
            }

            if (in_array($requestedExtension, $extensions, true)) {
                $extensions = array_values(array_unique([
                    $requestedExtension,
                    ...$extensions,
                ]));
            } else {
                $extensions[] = $requestedExtension;
            }
        }

        $domains = array_map(
            fn (string $extension) => "{$domainName}.{$extension}",
            $extensions
        );

        return array_values(array_unique($domains));
    }

    /**
     * Generate a stable cache key for a list of domains.
     */
    public function resultCacheKey(array $domains): string
    {
        sort($domains);

        return 'dynadot:availability:' . hash('sha256', implode('|', $domains));
    }

    /**
     * Retrieve cached availability results.
     */
    public function getCachedResults(array $domains): ?array
    {
        return Cache::get($this->resultCacheKey($domains));
    }

    /**
     * Cache successful availability results.
     */
    public function cacheResults(array $domains, array $results): void
    {
        Cache::put(
            $this->resultCacheKey($domains),
            $results,
            now()->addMinutes(self::CACHE_MINUTES)
        );
    }

    /**
     * Check the availability of a domain and its suggested extensions.
     */
    public function checkAvailability(
        string $domainName,
        ?string $requestedExtension = null
    ): array {
        $domains = $this->buildDomains($domainName, $requestedExtension);

        $cached = $this->getCachedResults($domains);

        if ($cached !== null) {
            return $cached;
        }

        $results = [];

        $batchSize = (int) config(
            'services.dynadot.search_batch_size',
            100
        );

        $batchSize = max(1, min(100, $batchSize));

        foreach (array_chunk($domains, $batchSize) as $domainBatch) {
            $batchResults = $this->bulkSearch($domainBatch);

            $results = array_merge($results, $batchResults);
        }

        /*
         * Do not cache until every requested domain has a valid result.
         */
        $returnedDomains = array_map(
            fn (array $result) => $result['domain'],
            $results
        );

        $missingDomains = array_values(array_diff($domains, $returnedDomains));

        if ($missingDomains !== []) {
            Log::warning('Dynadot returned an incomplete domain search.', [
                'requested_count' => count($domains),
                'returned_count' => count($results),
                'missing_domains' => $missingDomains,
            ]);

            throw new RuntimeException(
                'The domain provider returned incomplete search results. Please try again.'
            );
        }

        $this->cacheResults($domains, $results);

        return $results;
    }

    /**
     * Retrieve fresh availability and pricing for exact domains.
     *
     * Used by the cart and checkout, without using cached quotes.
     */
    public function freshQuotes(array $domains): array
    {
        $domains = array_values(array_unique(array_map(
            fn (string $domain) => strtolower(trim($domain)),
            $domains
        )));

        if ($domains === [] || count($domains) > 20) {
            throw new \InvalidArgumentException(
                'Invalid number of domains requested.'
            );
        }

        foreach ($domains as $domain) {
            if (! preg_match(
                '/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.[a-z]{2,63}$/D',
                $domain
            )) {
                throw new \InvalidArgumentException(
                    'Invalid domain name.'
                );
            }
        }

        $results = [];

        $batchSize = max(1, min(100, (int) config(
            'services.dynadot.search_batch_size',
            100
        )));

        foreach (array_chunk($domains, $batchSize) as $batch) {
            foreach ($this->bulkSearch($batch) as $result) {
                $domain = $result['domain'];

                if (
                    ! in_array($domain, $batch, true) ||
                    isset($results[$domain])
                ) {
                    throw new RuntimeException(
                        'Unexpected domain provider response.'
                    );
                }

                $results[$domain] = $result;
            }
        }

        if (array_diff($domains, array_keys($results)) !== []) {
            throw new RuntimeException(
                'The provider returned incomplete pricing information.'
            );
        }

        return $results;
    }

    /**
     * Request availability and pricing for a batch of domains
     * using the legacy Dynadot API.
     */
    private function bulkSearch(array $domains): array
    {
        $apiKey = config('services.dynadot.api_key');

        if (blank($apiKey)) {
            throw new RuntimeException(
                'Dynadot API credentials are not configured.'
            );
        }

        $currency = strtoupper((string) config(
            'services.domain_pricing.currency',
            'USD'
        ));

        /*
         * Legacy API expects domain0, domain1, domain2, etc.
         * Do not send a comma-separated domain_name_list here.
         */
        $params = [
            'key' => $apiKey,
            'command' => 'search',
            'show_price' => 1,
            'currency' => $currency,
        ];

        foreach (array_values($domains) as $index => $domain) {
            $params["domain{$index}"] = $domain;
        }

        try {
            $response = Http::timeout(35)
                ->connectTimeout(10)
                ->acceptJson()
                ->get(self::API_URL, $params);
        } catch (\Throwable $exception) {
            /*
             * Never log the request URL or query parameters.
             * The legacy API key is sent in the query string.
             */
            Log::error('Dynadot legacy API connection failed.', [
                'exception' => $exception::class,
                'domain_count' => count($domains),
            ]);

            throw new RuntimeException(
                'Unable to connect to the domain provider. Please try again.',
            );
        }

        if ($response->status() === 429) {
            throw new RuntimeException(
                'Domain search is temporarily busy. Please try again shortly.'
            );
        }

        if (! $response->successful()) {
            Log::warning('Dynadot legacy API returned an unsuccessful response.', [
                'http_status' => $response->status(),
                'domain_count' => count($domains),
            ]);

            throw new RuntimeException(
                'The domain provider could not complete your search.'
            );
        }

        $payload = $response->json();

        $searchResponse = is_array($payload)
            ? ($payload['SearchResponse'] ?? null)
            : null;

        if (
            ! is_array($searchResponse) ||
            (string) ($searchResponse['ResponseCode'] ?? '') !== '0'
        ) {
            Log::warning('Dynadot legacy API returned an unexpected response.', [
                'http_status' => $response->status(),
                'provider_response_code' => $searchResponse['ResponseCode'] ?? null,
                'domain_count' => count($domains),
            ]);

            throw new RuntimeException(
                'The domain provider returned an unexpected response.'
            );
        }

        $providerResults = $searchResponse['SearchResults'] ?? null;

        if (! is_array($providerResults)) {
            throw new RuntimeException(
                'The domain provider returned invalid availability data.'
            );
        }

        $mappedResults = [];

        foreach ($providerResults as $item) {
            if (! is_array($item) || blank($item['DomainName'] ?? null)) {
                continue;
            }

            $domain = strtolower(trim((string) $item['DomainName']));

            $providerStatus = strtolower(
                (string) ($item['Status'] ?? '')
            );

            $available = strtolower(
                (string) ($item['Available'] ?? '')
            );

            /*
             * A system_busy result is not the same as an unavailable domain.
             * Throw so the existing queued job can retry the search.
             */
            if (
                $providerStatus === 'system_busy' ||
                strtolower((string) ($item['Error'] ?? '')) === 'system_busy'
            ) {
                Log::warning('Dynadot reported a busy domain search result.', [
                    'domain' => $domain,
                ]);

                throw new RuntimeException(
                    'The domain provider is temporarily busy. Please try again.'
                );
            }

            if ($providerStatus !== 'success') {
                Log::warning('Dynadot returned an unsuccessful domain result.', [
                    'domain' => $domain,
                    'provider_status' => $providerStatus,
                ]);

                throw new RuntimeException(
                    'The domain provider could not verify all search results. Please try again.'
                );
            }

            if (! in_array($available, ['yes', 'no'], true)) {
                Log::warning('Dynadot returned an unknown availability status.', [
                    'domain' => $domain,
                    'provider_availability' => $available,
                ]);

                throw new RuntimeException(
                    'The domain provider returned an invalid availability status.'
                );
            }

            $isAvailable = $available === 'yes';

            $providerPrice = (string) ($item['Price'] ?? '');

            $registrationCost = $isAvailable
                ? $this->extractPrice($providerPrice, 'registration', $currency)
                : null;

            $renewalCost = $isAvailable
                ? $this->extractPrice($providerPrice, 'renewal', $currency)
                : null;

            $registrationPrice = $isAvailable
                ? $this->customerPrice($registrationCost)
                : null;

            $renewalPrice = $isAvailable
                ? $this->customerPrice($renewalCost)
                : null;

            $mappedResults[] = [
                'domain' => $domain,
                'available' => $isAvailable,

                'status' => $isAvailable
                    ? 'available'
                    : 'registered',

                'message' => $item['Error'] ?? null,

                // Internal provider costs; never show these to customers.
                'provider_currency' => $currency,
                'provider_registration_cost' => $registrationCost,
                'provider_renewal_cost' => $renewalCost,

                // Customer-facing prices.
                'registration_price' => $registrationPrice,
                'renewal_price' => $renewalPrice,
                'currency' => $currency,

                'pricing_available' => $isAvailable
                    && $registrationPrice !== null
                    && $renewalPrice !== null,
            ];
        }

        /*
         * Detect omitted domains in this individual batch.
         */
        $requestedDomains = array_map(
            fn ($domain) => strtolower($domain),
            $domains
        );

        $returnedDomains = array_column($mappedResults, 'domain');

        $missingDomains = array_values(
            array_diff($requestedDomains, $returnedDomains)
        );

        if ($missingDomains !== []) {
            Log::warning('Dynadot omitted domains from a legacy search response.', [
                'requested_count' => count($domains),
                'returned_count' => count($mappedResults),
                'missing_domains' => $missingDomains,
            ]);

            throw new RuntimeException(
                'The domain provider returned incomplete search results. Please try again.'
            );
        }

        return $mappedResults;
    }

    /**
     * Extract registration or renewal price from Dynadot's legacy price text.
     *
     * Example:
     * Registration Price: 10.88 in USD and Renewal price: 10.88 in USD
     */
    private function extractPrice(
        string $priceText,
        string $priceType,
        string $currency
    ): ?string {
        $label = $priceType === 'registration'
            ? 'Registration\s+Price'
            : 'Renewal\s+price';

        $pattern = '/'.$label.':\s*([0-9]+(?:\.[0-9]+)?)\s+in\s+([A-Z]{3})/i';

        if (! preg_match($pattern, $priceText, $matches)) {
            return null;
        }

        $price = $matches[1];
        $returnedCurrency = strtoupper($matches[2]);

        if ($returnedCurrency !== $currency) {
            Log::warning('Dynadot returned a price in an unexpected currency.', [
                'expected_currency' => $currency,
                'returned_currency' => $returnedCurrency,
                'price_type' => $priceType,
            ]);

            return null;
        }

        if (! is_numeric($price) || ! is_finite((float) $price) || (float) $price < 0) {
            return null;
        }

        return number_format((float) $price, 2, '.', '');
    }

    /**
     * Calculate the customer-facing price from a valid provider price.
     */
    private function customerPrice(mixed $providerPrice): ?string
    {
        if (
            ! is_numeric($providerPrice) ||
            ! is_finite((float) $providerPrice) ||
            (float) $providerPrice < 0
        ) {
            return null;
        }

        $markup = (float) config(
            'services.domain_pricing.markup_percent',
            20
        );

        if (! is_finite($markup) || $markup < 0 || $markup > 500) {
            throw new RuntimeException(
                'The domain pricing markup configuration is invalid.'
            );
        }

        return number_format(
            round((float) $providerPrice * (1 + $markup / 100), 2),
            2,
            '.',
            ''
        );
    }
}