<?php

namespace App\Http\Controllers\Webhooks;

use App\Exceptions\PaymentGatewayException;
use App\Http\Controllers\Controller;
use App\Models\PaymentWebhookEvent;
use App\Services\Payments\Webhooks\SafepayWebhookVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SafepayWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        SafepayWebhookVerifier $verifier
    ): JsonResponse {
        $environment = config('services.safepay.environment');

        if (
            ! in_array(
                $environment,
                ['sandbox', 'production'],
                true
            )
        ) {
            abort(503);
        }

        if (! filled(config('services.safepay.webhook_secret'))) {
            abort(503);
        }

        $payload = $request->getContent();

        if (strlen($payload) > 262144) {
            return response()->json([
                'message' => 'Payload too large.',
            ], 413);
        }

        try {
            $verifier->verify(
                $payload,
                $request->header('X-SFPY-SIGNATURE')
            );
        } catch (PaymentGatewayException $exception) {
            return response()->json([
                'message' => 'Invalid webhook.',
            ], 400);
        }

        $eventHash = hash('sha256', $payload);

        PaymentWebhookEvent::query()->firstOrCreate(
            [
                'gateway' => 'safepay',
                'environment' => $environment,
                'event_hash' => $eventHash,
            ],
            [
                'payload' => $payload,
                'status' => 'pending',
                'received_at' => now(),
            ]
        );

        return response()->json([
            'received' => true,
        ], 200);
    }
}