<?php

namespace App\Contracts;

interface PaymentGateway
{
    /**
     * Create a hosted checkout session with the payment provider.
     *
     * @param array<string, mixed> $paymentData
     * @return array<string, mixed>
     */
    public function createCheckout(array $paymentData): array;

    /**
     * Verify a payment using trusted provider-side information.
     *
     * @param array<string, mixed> $paymentData
     * @return array<string, mixed>
     */
    public function verifyPayment(array $paymentData): array;

    /**
     * Request a full or partial refund from the provider.
     *
     * @param array<string, mixed> $refundData
     * @return array<string, mixed>
     */
    public function refundPayment(array $refundData): array;
}