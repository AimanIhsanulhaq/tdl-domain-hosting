<?php

use App\Exceptions\PaymentGatewayException;
use App\Services\Payments\SafepayClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();

    config([
        'services.safepay.environment' => 'sandbox',
        'services.safepay.base_url' =>
            'https://sandbox.api.getsafepay.com',
        'services.safepay.api_key' => 'test-public-key',
        'services.safepay.secret_key' => 'test-secret-key',
        'services.safepay.timeout' => 30,
    ]);
});

test('safepay creates a payment tracker', function () {
    Http::fake([
        'https://sandbox.api.getsafepay.com/order/payments/v3/' =>
            Http::response([
                'data' => [
                    'tracker' => [
                        'token' => 'track_test-001',
                        'state' => 'TRACKER_STARTED',
                    ],
                ],
                'status' => [
                    'errors' => [],
                    'message' => 'success',
                ],
            ], 201),
    ]);

    $tracker = app(SafepayClient::class)->createTracker(
        10000,
        'PKR',
        'DOMNEX-TEST-001'
    );

    expect($tracker['token'])->toBe('track_test-001');

    Http::assertSent(function (Request $request) {
        return $request->method() === 'POST'
            && $request->hasHeader(
                'X-SFPY-MERCHANT-SECRET',
                'test-secret-key'
            )
            && $request['merchant_api_key'] === 'test-public-key'
            && $request['amount'] === 10000
            && $request['currency'] === 'PKR'
            && $request['mode'] === 'payment'
            && $request['intent'] === 'CYBERSOURCE'
            && $request['metadata']['order_id'] === 'DOMNEX-TEST-001';
    });

    Http::assertSentCount(1);
});

test('safepay generates a passport token', function () {
    Http::fake([
        'https://sandbox.api.getsafepay.com/client/passport/v1/token' =>
            Http::response([
                'data' => 'test-passport-token',
            ], 200),
    ]);

    $token = app(SafepayClient::class)->createPassportToken();

    expect($token)->toBe('test-passport-token');

    Http::assertSent(function (Request $request) {
        return $request->method() === 'POST'
            && $request->hasHeader(
                'X-SFPY-MERCHANT-SECRET',
                'test-secret-key'
            );
    });

    Http::assertSentCount(1);
});

test('safepay retrieves tracker status', function () {
    Http::fake([
        'https://sandbox.api.getsafepay.com/order/payments/v3/track_test-001/status' =>
            Http::response([
                'data' => [
                    'tracker' => [
                        'token' => 'track_test-001',
                        'state' => 'TRACKER_STARTED',
                    ],
                ],
            ], 200),
    ]);

    $response = app(SafepayClient::class)
        ->fetchTracker('track_test-001');

    expect(data_get($response, 'data.tracker.token'))
        ->toBe('track_test-001');

    Http::assertSent(fn (Request $request) =>
        $request->method() === 'GET'
    );

    Http::assertSentCount(1);
});

test('invalid tracker references are rejected', function () {
    Http::fake();

    expect(fn () => app(SafepayClient::class)
        ->fetchTracker('../invalid'))
        ->toThrow(PaymentGatewayException::class);

    Http::assertNothingSent();
});

test('safepay rejects malformed tracker responses', function () {
    Http::fake([
        '*' => Http::response([
            'data' => [],
        ], 200),
    ]);

    expect(fn () => app(SafepayClient::class)->createTracker(
        10000,
        'PKR',
        'DOMNEX-TEST-002'
    ))->toThrow(
        PaymentGatewayException::class,
        'Safepay returned an invalid payment tracker.'
    );
});

test('safepay rejects malformed passport responses', function ($response) {
    Http::fake([
        '*' => Http::response($response, 200),
    ]);

    expect(fn () => app(SafepayClient::class)->createPassportToken())
        ->toThrow(
            PaymentGatewayException::class,
            'Safepay returned an invalid passport token.'
        );

    Http::assertSentCount(1);

})->with([
    'missing data' => [[]],
    'empty token' => [['data' => '']],
    'whitespace token' => [['data' => '   ']],
    'null token' => [['data' => null]],
    'numeric token' => [['data' => 12345]],
    'array instead of token' => [['data' => []]],
    'incorrect nested structure' => [
        ['data' => ['token' => 'test-token']],
    ],
]);

test('safepay handles unsuccessful API responses', function ($status) {
    Http::fake([
        '*' => Http::response([], $status),
    ]);

    expect(fn () => app(SafepayClient::class)->createTracker(
        10000,
        'PKR',
        'DOMNEX-TEST-003'
    ))->toThrow(
        PaymentGatewayException::class,
        "Safepay API request failed (HTTP {$status})."
    );

    Http::assertSentCount(1);

})->with([401, 403, 422, 429, 500]);

test('safepay rejects mismatched API environments', function () {
    Http::fake();

    config([
        'services.safepay.base_url' =>
            'https://api.getsafepay.com',
    ]);

    expect(fn () => app(SafepayClient::class)->createPassportToken())
        ->toThrow(
            PaymentGatewayException::class,
            'Safepay API URL does not match its environment.'
        );

    Http::assertNothingSent();
});

test('safepay rejects missing credentials', function () {
    Http::fake();

    config([
        'services.safepay.secret_key' => null,
    ]);

    expect(fn () => app(SafepayClient::class)->createPassportToken())
        ->toThrow(
            PaymentGatewayException::class,
            'Required Safepay credentials are missing.'
        );

    Http::assertNothingSent();
});

test('safepay does not retry failed connections automatically', function () {
    Http::fake([
        '*' => Http::failedConnection(),
    ]);

    expect(fn () => app(SafepayClient::class)->createTracker(
        10000,
        'PKR',
        'DOMNEX-TEST-004'
    ))->toThrow(
        PaymentGatewayException::class,
        'Safepay connection failed.'
    );
});

test('safepay rejects provider errors in successful HTTP responses', function () {
    Http::fake([
        '*' => Http::response([
            'status' => [
                'errors' => ['Invalid request'],
            ],
        ], 200),
    ]);

    expect(fn () => app(SafepayClient::class)->createPassportToken())
        ->toThrow(
            PaymentGatewayException::class,
            'Safepay rejected the API request.'
        );
});