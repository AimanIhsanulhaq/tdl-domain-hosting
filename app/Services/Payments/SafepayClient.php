<?php

namespace App\Services\Payments;

use App\Exceptions\PaymentGatewayException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class SafepayClient
{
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
            ->connectTimeout(10)
            ->timeout(
                (int) config('services.safepay.timeout', 30)
            )
            ->withoutRedirecting();
    }
}