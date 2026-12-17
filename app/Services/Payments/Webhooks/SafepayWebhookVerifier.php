<?php

namespace App\Services\Payments\Webhooks;

use App\Exceptions\PaymentGatewayException;
use JsonException;

class SafepayWebhookVerifier
{
    /**
     * Authenticate and decode an incoming webhook.
     */
    public function verify(
        string $payload,
        ?string $signature
    ): array {
        $secret = config('services.safepay.webhook_secret');

        if (
            ! is_string($secret) ||
            trim($secret) === ''
        ) {
            throw new PaymentGatewayException(
                'Safepay webhook secret is not configured.'
            );
        }

        if (
            ! is_string($signature) ||
            ! preg_match('/^[a-fA-F0-9]{128}$/D', $signature)
        ) {
            throw new PaymentGatewayException(
                'Invalid Safepay webhook signature.'
            );
        }

        if (
            $payload === '' ||
            strlen($payload) > 262144
        ) {
            throw new PaymentGatewayException(
                'Invalid Safepay webhook payload.'
            );
        }

        $expectedSignature = hash_hmac(
            'sha512',
            $payload,
            $secret
        );

        if (
            ! hash_equals(
                $expectedSignature,
                strtolower($signature)
            )
        ) {
            throw new PaymentGatewayException(
                'Safepay webhook signature verification failed.'
            );
        }

        try {
            $data = json_decode(
                $payload,
                true,
                64,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new PaymentGatewayException(
                'Invalid Safepay webhook JSON.'
            );
        }

        if (
            ! is_array($data) ||
            $data === [] ||
            array_is_list($data)
        ) {
            throw new PaymentGatewayException(
                'Invalid Safepay webhook structure.'
            );
        }

        return $data;
    }
}