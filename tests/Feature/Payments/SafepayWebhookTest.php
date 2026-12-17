<?php

use App\Models\PaymentWebhookEvent;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();

    config([
        'services.safepay.environment' => 'sandbox',
        'services.safepay.webhook_secret' => 'test-webhook-secret',
    ]);
});

function sendSafepayTestWebhook(
    string $payload,
    ?string $signature = null
) {
    $server = [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ];

    if ($signature !== null) {
        $server['HTTP_X_SFPY_SIGNATURE'] = $signature;
    }

    return test()->call(
        'POST',
        '/webhooks/payments/safepay',
        [],
        [],
        [],
        $server,
        $payload
    );
}

test('valid signed webhook is stored', function () {
    $payload = '{"test":"payment-notification"}';

    $signature = hash_hmac(
        'sha512',
        $payload,
        'test-webhook-secret'
    );

    sendSafepayTestWebhook($payload, $signature)
        ->assertOk()
        ->assertJson(['received' => true]);

    $event = PaymentWebhookEvent::query()->sole();

    expect($event->gateway)->toBe('safepay')
        ->and($event->environment)->toBe('sandbox')
        ->and($event->status)->toBe('pending')
        ->and($event->payload)->toBe($payload);

    expect($event->getRawOriginal('payload'))
        ->not->toBe($payload);
});

test('duplicate webhook delivery is stored only once', function () {
    $payload = '{"test":"duplicate-notification"}';

    $signature = hash_hmac(
        'sha512',
        $payload,
        'test-webhook-secret'
    );

    sendSafepayTestWebhook($payload, $signature)
        ->assertOk();

    sendSafepayTestWebhook($payload, $signature)
        ->assertOk();

    expect(PaymentWebhookEvent::count())->toBe(1);
});

test('webhook without signature is rejected', function () {
    sendSafepayTestWebhook('{"test":true}')
        ->assertStatus(400);

    expect(PaymentWebhookEvent::count())->toBe(0);
});

test('webhook with incorrect signature is rejected', function () {
    sendSafepayTestWebhook(
        '{"test":true}',
        str_repeat('a', 128)
    )->assertStatus(400);

    expect(PaymentWebhookEvent::count())->toBe(0);
});

test('modified webhook payload is rejected', function () {
    $original = '{"amount":10000}';

    $signature = hash_hmac(
        'sha512',
        $original,
        'test-webhook-secret'
    );

    sendSafepayTestWebhook(
        '{"amount":50000}',
        $signature
    )->assertStatus(400);

    expect(PaymentWebhookEvent::count())->toBe(0);
});

test('signed malformed json is rejected', function () {
    $payload = '{"invalid":';

    $signature = hash_hmac(
        'sha512',
        $payload,
        'test-webhook-secret'
    );

    sendSafepayTestWebhook($payload, $signature)
        ->assertStatus(400);

    expect(PaymentWebhookEvent::count())->toBe(0);
});

test('webhook fails safely when secret is missing', function () {
    config([
        'services.safepay.webhook_secret' => null,
    ]);

    sendSafepayTestWebhook('{"test":true}')
        ->assertStatus(503);

    expect(PaymentWebhookEvent::count())->toBe(0);
});

test('oversized webhook payload is rejected', function () {
    $payload = str_repeat('a', 262145);

    $signature = hash_hmac(
        'sha512',
        $payload,
        'test-webhook-secret'
    );

    sendSafepayTestWebhook($payload, $signature)
        ->assertStatus(413);

    expect(PaymentWebhookEvent::count())->toBe(0);
});