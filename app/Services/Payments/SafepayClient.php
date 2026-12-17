<?php

namespace App\Services\Payments;

use App\Exceptions\PaymentGatewayException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class SafepayClient
{
    /**
     * Create a Safepay payment tracker.
     */
    public function createTracker(
        int $amountMinor,
        string $currency,
        string $reference
    ): array {
        $response = $this->send('POST', '/order/payments/v3/', [
            'merchant_api_key' => $this->credential('api_key'),
            'intent' => 'CYBERSOURCE',
            'mode' => 'payment',
            'currency' => $currency,
            'amount' => $amountMinor,
            'entry_mode' => 'raw',
            'metadata' => [
                'source' => 'domnex',
                'order_id' => $reference,
            ],
        ]);

        $tracker = data_get($response, 'data.tracker');

        if (
            ! is_array($tracker) ||
            ! is_string($tracker['token'] ?? null) ||
            ! str_starts_with($tracker['token'], 'track_')
        ) {
            throw new PaymentGatewayException(
                'Safepay returned an invalid payment tracker.'
            );
        }

        return $tracker;
    }

    /**
     * Generate a time-based authentication token.
     */
    public function createPassportToken(): string
    {
        $response = $this->send(
            'POST',
            '/client/passport/v1/token'
        );

        $token = data_get($response, 'data');

        if (! is_string($token) || trim($token) === '') {
            throw new PaymentGatewayException(
                'Safepay returned an invalid passport token.'
            );
        }

        return $token;
    }

    /**
     * Retrieve the current provider-side payment status.
     */
    public function fetchTracker(string $tracker): array
    {
        if (! preg_match('/^track_[a-zA-Z0-9-]+$/D', $tracker)) {
            throw new PaymentGatewayException(
                'Invalid Safepay tracker reference.'
            );
        }

        return $this->send(
            'GET',
            "/order/payments/v3/{$tracker}/status"
        );
    }

    /**
     * Retrieve detailed financial information for a payment.
     */
    public function fetchPaymentReport(string $tracker): array
    {
        if (! preg_match('/^track_[a-zA-Z0-9-]+$/D', $tracker)) {
            throw new PaymentGatewayException(
                'Invalid Safepay tracker reference.'
            );
        }

        return $this->send(
            'GET',
            "/reporter/api/v2/payments/{$tracker}"
        );
    }

    /**
     * Send an authenticated request to Safepay.
     */
    private function send(
        string $method,
        string $endpoint,
        array $payload = []
    ): array {
        try {
            $request = $this->request();

            $response = match ($method) {
                'GET' => $request->get($endpoint),
                'POST' => $request->post(
                    $endpoint,
                    $payload === [] ? (object) [] : $payload
                ),
                default => throw new PaymentGatewayException(
                    'Unsupported Safepay HTTP method.'
                ),
            };

        } catch (ConnectionException $exception) {
            throw new PaymentGatewayException(
                'Safepay connection failed. The request outcome may be unknown.'
            );
        }

        if (! $response->successful()) {
            throw new PaymentGatewayException(
                "Safepay API request failed (HTTP {$response->status()})."
            );
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new PaymentGatewayException(
                'Safepay returned an invalid API response.'
            );
        }

        $errors = data_get($data, 'status.errors', []);

        if (! empty($errors)) {
            throw new PaymentGatewayException(
                'Safepay rejected the API request.'
            );
        }

        return $data;
    }

    /**
     * Configure the authenticated HTTP client.
     */
    private function request(): PendingRequest
    {
        $environment = config('services.safepay.environment');

        $baseUrl = rtrim(
            (string) config('services.safepay.base_url'),
            '/'
        );

        $expectedBaseUrl = match ($environment) {
            'sandbox' => 'https://sandbox.api.getsafepay.com',
            'production' => 'https://api.getsafepay.com',
            default => throw new PaymentGatewayException(
                'Invalid Safepay environment.'
            ),
        };

        if ($baseUrl !== $expectedBaseUrl) {
            throw new PaymentGatewayException(
                'Safepay API URL does not match its environment.'
            );
        }

        return Http::baseUrl($baseUrl)
            ->acceptJson()
            ->asJson()
            ->withHeaders([
                'X-SFPY-MERCHANT-SECRET' =>
                    $this->credential('secret_key'),
            ])
            ->connectTimeout(10)
            ->timeout(
                (int) config('services.safepay.timeout', 30)
            )
            ->withoutRedirecting();
    }

    /**
     * Retrieve and validate a configured credential.
     */
    private function credential(string $key): string
    {
        $value = config("services.safepay.{$key}");

        if (! is_string($value) || trim($value) === '') {
            throw new PaymentGatewayException(
                'Required Safepay credentials are missing.'
            );
        }

        return $value;
    }
}