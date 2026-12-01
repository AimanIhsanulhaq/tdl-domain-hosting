<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentGatewayException;

class SafepayGateway implements PaymentGateway
{
    public function __construct(
        private readonly SafepayClient $client
    ) {
    }

    public function createCheckout(array $paymentData): array
    {
        $this->validatePaymentData($paymentData);

        throw new PaymentGatewayException(
            'Safepay checkout integration is not yet enabled.'
        );
    }

    public function verifyPayment(array $paymentData): array
    {
        throw new PaymentGatewayException(
            'Safepay payment verification is not yet enabled.'
        );
    }

    public function refundPayment(array $refundData): array
    {
        throw new PaymentGatewayException(
            'Safepay refunds are not yet enabled.'
        );
    }

    private function validatePaymentData(array $paymentData): void
    {
        $amount = $paymentData['amount_minor'] ?? null;

        if (! is_int($amount) || $amount <= 0) {
            throw new PaymentGatewayException(
                'Payment amount must be a positive integer in minor units.'
            );
        }

        $currency = $paymentData['currency'] ?? null;

        if (
            ! is_string($currency) ||
            ! in_array(
                $currency,
                config('payments.gateways.safepay.currencies', []),
                true
            )
        ) {
            throw new PaymentGatewayException(
                'The payment currency is not supported by Safepay.'
            );
        }

        $reference = $paymentData['reference'] ?? null;

        if (
            ! is_string($reference) ||
            trim($reference) === '' ||
            strlen($reference) > 100
        ) {
            throw new PaymentGatewayException(
                'A valid payment reference is required.'
            );
        }
    }
}