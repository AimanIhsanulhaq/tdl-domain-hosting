<?php

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentGatewayException;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Payments\SafepayGateway;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Request;

beforeEach(function () {
    Http::preventStrayRequests();

    config([
        'payments.default' => 'safepay',
        'payments.gateways.safepay.enabled' => true,
        'payments.gateways.safepay.driver' => SafepayGateway::class,
        'payments.gateways.safepay.currencies' => ['PKR'],
        'app.url' => 'http://localhost:8000',

        'services.safepay.environment' => 'sandbox',
        'services.safepay.base_url' =>
            'https://sandbox.api.getsafepay.com',
        'services.safepay.api_key' => 'test-public-key',
        'services.safepay.secret_key' => 'test-secret-key',
        'services.safepay.timeout' => 30,
    ]);
});

test('default payment gateway is safepay', function () {
    $manager = app(PaymentGatewayManager::class);

    expect($manager->defaultGateway())
        ->toBe('safepay');
});

test('manager resolves the safepay gateway', function () {
    $gateway = app(PaymentGatewayManager::class)->gateway();

    expect($gateway)
        ->toBeInstanceOf(SafepayGateway::class)
        ->toBeInstanceOf(PaymentGateway::class);
});

test('unsupported payment gateways are rejected', function () {
    app(PaymentGatewayManager::class)->gateway('unknown');

})->throws(PaymentGatewayException::class);

test('disabled payment gateways are rejected', function () {
    config([
        'payments.gateways.safepay.enabled' => false,
    ]);

    app(PaymentGatewayManager::class)->gateway('safepay');

})->throws(PaymentGatewayException::class);

test('available gateways are filtered by currency', function () {
    $manager = app(PaymentGatewayManager::class);

    expect($manager->availableGateways('PKR'))
        ->toBe(['safepay']);

    expect($manager->availableGateways('USD'))
        ->toBe([]);
});

test('invalid payment amounts are rejected', function ($amount) {
    $gateway = app(PaymentGatewayManager::class)->gateway();

    $gateway->createCheckout([
        'reference' => 'TEST-PAY-001',
        'amount_minor' => $amount,
        'currency' => 'PKR',
    ]);

})->with([
    'zero' => [0],
    'negative' => [-100],
    'decimal' => [100.50],
    'string' => ['10000'],
    'null' => [null],
])->throws(
    PaymentGatewayException::class,
    'Payment amount must be a positive integer in minor units.'
);

test('unsupported payment currencies are rejected', function () {
    $gateway = app(PaymentGatewayManager::class)->gateway();

    $gateway->createCheckout([
        'reference' => 'TEST-PAY-002',
        'amount_minor' => 10000,
        'currency' => 'USD',
    ]);

})->throws(
    PaymentGatewayException::class,
    'The payment currency is not supported by Safepay.'
);

test('missing payment references are rejected', function () {
    $gateway = app(PaymentGatewayManager::class)->gateway();

    $gateway->createCheckout([
        'amount_minor' => 10000,
        'currency' => 'PKR',
    ]);

})->throws(
    PaymentGatewayException::class,
    'A valid payment reference is required.'
);

test('safepay creates a hosted checkout session', function () {
    Http::fake([
        'https://sandbox.api.getsafepay.com/client/passport/v1/token' =>
            Http::response([
                'data' => 'test-passport-token',
            ], 200),

        'https://sandbox.api.getsafepay.com/order/payments/v3/' =>
            Http::response([
                'data' => [
                    'tracker' => [
                        'token' => 'track_test-001',
                        'state' => 'TRACKER_STARTED',
                    ],
                ],
            ], 201),
    ]);

    $gateway = app(PaymentGatewayManager::class)->gateway();

    $result = $gateway->createCheckout([
        'reference' => 'DOMNEX-TEST-001',
        'amount_minor' => 10000,
        'currency' => 'PKR',
        'return_url' =>
            'http://localhost:8000/sandbox/safepay/success',
        'cancel_url' =>
            'http://localhost:8000/sandbox/safepay/cancel',
    ]);

    expect($result['gateway'])->toBe('safepay')
        ->and($result['reference'])->toBe('DOMNEX-TEST-001')
        ->and($result['provider_reference'])->toBe('track_test-001')
        ->and($result['amount_minor'])->toBe(10000)
        ->and($result['currency'])->toBe('PKR')
        ->and($result['status'])->toBe('pending');

    $url = parse_url($result['checkout_url']);

    expect($url['scheme'])->toBe('https')
        ->and($url['host'])->toBe('sandbox.api.getsafepay.com')
        ->and($url['path'])->toBe('/embedded');

    parse_str($url['query'], $query);

    expect($query['environment'])->toBe('sandbox')
        ->and($query['tracker'])->toBe('track_test-001')
        ->and($query['tbt'])->toBe('test-passport-token')
        ->and($query['source'])->toBe('hosted')
        ->and($query['redirect_url'])->toBe(
            'http://localhost:8000/sandbox/safepay/success'
        )
        ->and($query['cancel_url'])->toBe(
            'http://localhost:8000/sandbox/safepay/cancel'
        );

    Http::assertSentCount(2);

    Http::assertSent(function (Request $request) {
        return str_contains(
            $request->url(),
            '/order/payments/v3/'
        ) && $request['amount'] === 10000;
    });
});

test('safepay verifies matching payment details', function () {
    Http::fake([
        'https://sandbox.api.getsafepay.com/order/payments/v3/track_test-001/status' =>
            Http::response([
                'data' => [
                    'tracker' => [
                        'token' => 'track_test-001',
                        'environment' => 'sandbox',
                        'state' => 'TRACKER_STARTED',
                        'mode' => 'payment',
                        'payment_method_kind' => 'card',

                        'purchase_totals' => [
                            'base_amount' => [
                                'currency' => 'PKR',
                                'amount' => 10000,
                            ],
                            'quote_amount' => [
                                'currency' => 'PKR',
                                'amount' => 10000,
                            ],
                        ],
                    ],
                ],
                'status' => [
                    'errors' => [],
                ],
            ], 200),
    ]);

    $gateway = app(PaymentGatewayManager::class)->gateway();

    $result = $gateway->verifyPayment([
        'reference' => 'DOMNEX-TEST-001',
        'provider_reference' => 'track_test-001',
        'amount_minor' => 10000,
        'currency' => 'PKR',
    ]);

    expect($result['details_verified'])->toBeTrue()
        ->and($result['payment_verified'])->toBeFalse()
        ->and($result['status'])->toBe('pending')
        ->and($result['provider_status'])->toBe('TRACKER_STARTED')
        ->and($result['amount_minor'])->toBe(10000)
        ->and($result['currency'])->toBe('PKR');

    Http::assertSentCount(1);
});

test('unfinished refund operations fail safely', function () {
    app(PaymentGatewayManager::class)
        ->gateway()
        ->refundPayment([]);

})->throws(PaymentGatewayException::class);

test('safepay rejects invalid checkout return URLs', function ($url) {
    Http::fake();

    $gateway = app(PaymentGatewayManager::class)->gateway();

    expect(fn () => $gateway->createCheckout([
        'reference' => 'DOMNEX-TEST-002',
        'amount_minor' => 10000,
        'currency' => 'PKR',
        'return_url' => $url,
        'cancel_url' =>
            'http://localhost:8000/sandbox/safepay/cancel',
    ]))->toThrow(PaymentGatewayException::class);

    Http::assertNothingSent();

})->with([
    'missing URL' => [null],
    'empty URL' => [''],
    'relative URL' => ['/checkout/success'],
    'external website' => ['https://example.com/success'],
    'invalid protocol' => ['javascript:alert(1)'],
    'different port' => ['http://localhost:9000/success'],
    'URL containing credentials' => [
        'http://user:password@localhost:8000/success',
    ],
]);

test('safepay rejects an external cancellation URL', function () {
    Http::fake();

    $gateway = app(PaymentGatewayManager::class)->gateway();

    expect(fn () => $gateway->createCheckout([
        'reference' => 'DOMNEX-TEST-003',
        'amount_minor' => 10000,
        'currency' => 'PKR',
        'return_url' =>
            'http://localhost:8000/sandbox/safepay/success',
        'cancel_url' => 'https://example.com/cancel',
    ]))->toThrow(PaymentGatewayException::class);

    Http::assertNothingSent();
});

test('safepay does not create a tracker when passport generation fails', function () {
    Http::fake([
        'https://sandbox.api.getsafepay.com/client/passport/v1/token' =>
            Http::response([], 401),
    ]);

    $gateway = app(PaymentGatewayManager::class)->gateway();

    expect(fn () => $gateway->createCheckout([
        'reference' => 'DOMNEX-TEST-004',
        'amount_minor' => 10000,
        'currency' => 'PKR',
        'return_url' =>
            'http://localhost:8000/sandbox/safepay/success',
        'cancel_url' =>
            'http://localhost:8000/sandbox/safepay/cancel',
    ]))->toThrow(PaymentGatewayException::class);

    Http::assertSentCount(1);
});

test('safepay rejects mismatched payment information', function (
    $field,
    $value
) {
    $tracker = [
        'token' => 'track_test-001',
        'environment' => 'sandbox',
        'state' => 'TRACKER_ENDED',
        'mode' => 'payment',

        'purchase_totals' => [
            'base_amount' => [
                'currency' => 'PKR',
                'amount' => 10000,
            ],
            'quote_amount' => [
                'currency' => 'PKR',
                'amount' => 10000,
            ],
        ],
    ];

    data_set($tracker, $field, $value);

    Http::fake([
        '*' => Http::response([
            'data' => [
                'tracker' => $tracker,
            ],
            'status' => [
                'errors' => [],
            ],
        ], 200),
    ]);

    $gateway = app(PaymentGatewayManager::class)->gateway();

    expect(fn () => $gateway->verifyPayment([
        'reference' => 'DOMNEX-TEST-001',
        'provider_reference' => 'track_test-001',
        'amount_minor' => 10000,
        'currency' => 'PKR',
    ]))->toThrow(PaymentGatewayException::class);

})->with([
    'incorrect tracker' => [
        'token', 'track_wrong-001',
    ],
    'incorrect environment' => [
        'environment', 'production',
    ],
    'incorrect payment mode' => [
        'mode', 'instrument',
    ],
    'incorrect base amount' => [
        'purchase_totals.base_amount.amount', 5000,
    ],
    'incorrect quote amount' => [
        'purchase_totals.quote_amount.amount', 5000,
    ],
    'incorrect base currency' => [
        'purchase_totals.base_amount.currency', 'USD',
    ],
    'incorrect quote currency' => [
        'purchase_totals.quote_amount.currency', 'USD',
    ],
    'missing state' => [
        'state', null,
    ],
]);

test('safepay maps payment states safely', function (
    $providerState,
    $expectedStatus
) {
    Http::fake([
        '*' => Http::response([
            'data' => [
                'tracker' => [
                    'token' => 'track_test-001',
                    'environment' => 'sandbox',
                    'state' => $providerState,
                    'mode' => 'payment',

                    'purchase_totals' => [
                        'base_amount' => [
                            'currency' => 'PKR',
                            'amount' => 10000,
                        ],
                        'quote_amount' => [
                            'currency' => 'PKR',
                            'amount' => 10000,
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $gateway = app(PaymentGatewayManager::class)->gateway();

    $result = $gateway->verifyPayment([
        'reference' => 'DOMNEX-TEST-001',
        'provider_reference' => 'track_test-001',
        'amount_minor' => 10000,
        'currency' => 'PKR',
    ]);

    expect($result['status'])->toBe($expectedStatus)
        ->and($result['payment_verified'])->toBeFalse();

})->with([
    ['TRACKER_STARTED', 'pending'],
    ['TRACKER_AUTHORIZED', 'processing'],
    ['TRACKER_ENROLLED', 'processing'],
    ['TRACKER_CANCELLED', 'cancelled'],
    ['TRACKER_EXPIRED', 'expired'],
    ['TRACKER_REFUNDED', 'refunded'],
    ['TRACKER_PARTIAL_REFUND', 'partially_refunded'],
    ['TRACKER_DISPUTED', 'disputed'],
    ['TRACKER_VOIDED', 'reversed'],
    ['TRACKER_REVERSED', 'reversed'],
    ['UNRECOGNIZED_STATE', 'unknown'],
]);