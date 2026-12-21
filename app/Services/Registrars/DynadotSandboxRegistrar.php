<?php

namespace App\Services\Registrars;

use App\Exceptions\RegistrarException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Sandbox-only legacy Dynadot API adapter.
 * No database writes, queue dispatches or financial state changes happen here.
 */
class DynadotSandboxRegistrar
{
    private const URL = 'https://api-sandbox.dynadot.com/api3.json';

    public function balances(): array
    {
        $result = $this->request('get_account_balance', 'GetAccountBalanceResponse');
        $rows = $result['BalanceList'] ?? null;

        if (! is_array($rows) || ! array_is_list($rows) || $rows === []) {
            throw new RegistrarException('Invalid sandbox balance response.');
        }

        $balances = [];

        foreach ($rows as $row) {
            $currency = $row['Currency'] ?? null;
            $amount = $row['Amount'] ?? null;

            if (! is_string($currency) || ! preg_match('/^[A-Z]{3}$/D', $currency)
                || ! is_string($amount) || ! preg_match('/^\d+(?:\.\d{1,4})?$/D', $amount)
                || array_key_exists($currency, $balances)) {
                throw new RegistrarException('Invalid sandbox balance response.');
            }

            $balances[$currency] = $amount;
        }

        return $balances;
    }

    /**
     * Fresh, single-domain lookup. The provider price text is evidence for
     * the later pricing guard, not an authorization to register the domain.
     */
    public function search(string $domain): array
    {
        $this->validateDomain($domain);
        $result = $this->request('search', 'SearchResponse', [
            'domain0' => $domain,
            'show_price' => 1,
            'currency' => 'USD',
        ]);

        $rows = $result['SearchResults'] ?? null;
        if (! is_array($rows) || ! array_is_list($rows) || count($rows) !== 1
            || ! is_array($rows[0])) {
            throw new RegistrarException('Invalid sandbox availability response.');
        }

        $row = $rows[0];
        if (($row['DomainName'] ?? null) !== $domain
            || (isset($row['Status']) && $row['Status'] !== 'success')
            || ! in_array($row['Available'] ?? null, ['yes', 'no'], true)) {
            throw new RegistrarException('Invalid sandbox availability response.');
        }

        $available = $row['Available'] === 'yes';
        $price = $row['Price'] ?? null;

        if ($available && (! is_string($price) || trim($price) === '' || strlen($price) > 500)) {
            throw new RegistrarException('Sandbox price is unavailable.');
        }

        return [
            'domain' => $domain,
            'available' => $available,
            // Never convert this to a price or infer premium status by guessing.
            'price_text' => $available ? $price : null,
            'environment' => 'sandbox',
        ];
    }

    /**
     * Accept only a provider-ready contact. The orchestration layer will
     * build these fields from the immutable encrypted registrant snapshot.
     * Phone country code and national number must be independently validated.
     */
    public function createContact(array $contact): string
    {
        $this->key(true);

        $required = [
            'name' => 201, 'email' => 254, 'phonecc' => 3,
            'phonenum' => 15, 'address1' => 200, 'city' => 100,
            'zip' => 20, 'country' => 2,
        ];
        $optional = ['organization' => 200, 'address2' => 200, 'state' => 100];
        $params = [];

        foreach ($required as $field => $max) {
            $params[$field] = $this->contactField($contact[$field] ?? null, $max);
        }
        foreach ($optional as $field => $max) {
            if (isset($contact[$field]) && $contact[$field] !== '') {
                $params[$field] = $this->contactField($contact[$field], $max);
            }
        }

        if (! filter_var($params['email'], FILTER_VALIDATE_EMAIL)
            || ! preg_match('/^[1-9][0-9]{0,2}$/D', $params['phonecc'])
            || ! preg_match('/^[0-9]{4,14}$/D', $params['phonenum'])
            || strlen($params['phonecc'].$params['phonenum']) > 15
            || ! preg_match('/^[A-Z]{2}$/D', $params['country'])) {
            throw new RegistrarException('Invalid registrar contact fields.');
        }

        $result = $this->request('create_contact', 'CreateContactResponse', $params, true);
        $id = $result['CreateContactContent']['ContactId'] ?? null;

        if (! $this->validContactId($id)) {
            // The remote contact may have been created even though the ID is invalid.
            throw new RegistrarException('Sandbox contact creation outcome is uncertain.');
        }

        return (string) $id;
    }

    /**
     * One year, ordinary ASCII .com/.net/.org only. The caller must first
     * persist a unique claim, verify payment, contact, availability and price.
     * Success is a registrar acknowledgement; not yet local fulfillment.
     */
    public function register(string $domain, string $contactId): array
    {
        $this->key(true);
        $this->validateDomain($domain);

        if (! $this->validContactId($contactId)) {
            throw new RegistrarException('Invalid registrar contact ID.');
        }

        $result = $this->request('register', 'RegisterResponse', [
            'domain' => $domain,
            'duration' => 1,
            'currency' => 'USD',
            'registrant_contact' => $contactId,
            'admin_contact' => $contactId,
            'technical_contact' => $contactId,
            'billing_contact' => $contactId,
            // Do not opt into premium registration.
        ], true);

        $expiration = $this->milliseconds($result['Expiration'] ?? null);

        if (($result['DomainName'] ?? null) !== $domain || $expiration === null) {
            throw new RegistrarException('Sandbox registration outcome is uncertain.');
        }

        return [
            'domain' => $domain,
            'environment' => 'sandbox',
            'acknowledged' => true,
            'expires_at_ms' => $expiration,
        ];
    }

    /**
     * Read back the registrar account's domain record. The fulfillment
     * service must independently match the saved contact IDs and dates.
     */
    public function domainInfo(string $domain): array
    {
        $this->validateDomain($domain);
        $result = $this->request('domain_info', 'DomainInfoResponse', ['domain' => $domain]);
        $info = $result['DomainInfo'] ?? null;

        if (! is_array($info) || ($info['Name'] ?? null) !== $domain) {
            throw new RegistrarException('Invalid sandbox domain information.');
        }

        $registered = $this->milliseconds($info['Registration'] ?? null);
        $expiration = $this->milliseconds($info['Expiration'] ?? null);
        $status = $info['Status'] ?? null;
        $contacts = [];

        foreach (['Registrant', 'Admin', 'Technical', 'Billing'] as $role) {
            $id = data_get($info, 'Whois.'.$role.'.ContactId');

            if (! $this->validContactId($id)) {
                throw new RegistrarException('Sandbox domain contact identity is unconfirmed.');
            }

            $contacts[strtolower($role)] = (string) $id;
        }

        if ($registered === null || $expiration === null || $expiration <= $registered
            || ! is_string($status) || ! preg_match('/^[a-zA-Z_ -]{1,60}$/D', $status)) {
            throw new RegistrarException('Invalid sandbox domain information.');
        }

        return [
            'domain' => $domain,
            'environment' => 'sandbox',
            'status' => strtolower($status),
            'registered_at_ms' => $registered,
            'expires_at_ms' => $expiration,
            'contacts' => $contacts,
        ];
    }

    private function request(string $command, string $root, array $params = [], bool $write = false): array
    {
        $key = $this->key($write);
        $error = $write
            ? 'Sandbox registrar write outcome is uncertain.'
            : 'Sandbox registrar request failed.';

        // The fixed host and separate credentials prevent production writes.
        // Do not retry or follow redirects. A failed write may already have run.
        try {
            $response = Http::acceptJson()
                ->withoutRedirecting()
                ->connectTimeout(10)
                ->timeout(30)
                ->get(self::URL, ['key' => $key, 'command' => $command, ...$params]);

            $body = $response->successful() ? $response->json() : null;
        } catch (Throwable) {
            // Never rethrow the original HTTP exception: the URL can contain
            // the API key and registrar contact information.
            throw new RegistrarException($error);
        }

        $result = is_array($body) ? ($body[$root] ?? null) : null;

        if (! is_array($result) || ! in_array($result['ResponseCode'] ?? null, [0, '0'], true)
            || ($root === 'SearchResponse'
                ? (isset($result['Status']) && $result['Status'] !== 'success')
                : (($result['Status'] ?? null) !== 'success'))) {
            throw new RegistrarException($error);
        }

        return $result;
    }

    private function key(bool $write = false): string
    {
        if (config('commerce.environment') !== 'sandbox'
            || config('registrar.dynadot.sandbox_enabled') !== true) {
            throw new RegistrarException('Dynadot sandbox is disabled.');
        }

        if ($write && config('registrar.dynadot.sandbox_writes_enabled') !== true) {
            throw new RegistrarException('Dynadot sandbox writes are disabled.');
        }

        $key = config('registrar.dynadot.sandbox_api_key');
        $live = config('services.dynadot.api_key');

        if (! is_string($key) || trim($key) === '' || trim($key) !== $key
            || (is_string($live) && $live !== '' && hash_equals($live, $key))) {
            throw new RegistrarException('Configure a separate Dynadot sandbox API key.');
        }

        return $key;
    }

    private function validateDomain(string $domain): void
    {
        // V1 checkout supports a single ordinary ASCII label in these TLDs.
        if (str_starts_with($domain, 'xn--')
            || ! preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.(?:com|net|org)$/D', $domain)) {
            throw new RegistrarException('Unsupported sandbox registration domain.');
        }
    }

    private function contactField(mixed $value, int $max): string
    {
        if (! is_string($value) || trim($value) === '' || mb_strlen($value) > $max
            || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            throw new RegistrarException('Invalid registrar contact fields.');
        }

        return trim($value);
    }

    private function validContactId(mixed $value): bool
    {
        return (is_string($value) || is_int($value))
            && preg_match('/^[1-9][0-9]{0,18}$/D', (string) $value) === 1;
    }

    private function milliseconds(mixed $value): ?int
    {
        // Dynadot documents Unix timestamps in milliseconds, not seconds.
        if ((! is_int($value) && ! is_string($value))
            || ! preg_match('/^[1-9][0-9]{12}$/D', (string) $value)) {
            return null;
        }

        return (int) $value;
    }
}
