<?php

use App\Exceptions\PaymentGatewayException;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Payments\SafepayGateway;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();

    config([
        'payments.default' => 'safepay',

        'payments.gateways.safepay.enabled' => true,

        'payments.gateways.safepay.driver' =>
            SafepayGateway::class,

        'payments.gateways.safepay.currencies' => ['PKR'],

        'services.safepay.environment' => 'sandbox',

        'services.safepay.base_url' =>
            'https://sandbox.api.getsafepay.com',

        'services.safepay.api_key' => 'test-public-key',

        'services.safepay.secret_key' => 'test-secret-key',

        'services.safepay.timeout' => 30,
    ]);
});

function safepayExpectedPayment(): array
{
    return [
        'reference' => 'DOMNEX-TEST-001',
        'provider_reference' => 'track_test-001',
        'amount_minor' => 10000,
        'currency' => 'PKR',
    ];
}

function safepayTestMoney(): array
{
    return [
        'currency' => 'PKR',
        'amount' => 10000,
    ];
}

function safepayCompletedTracker(): array
{
    return [
        'data' => [
            'tracker' => [
                'token' => 'track_test-001',
                'environment' => 'sandbox',
                'state' => 'TRACKER_ENDED',
                'mode' => 'payment',
                'payment_method_kind' => 'card',

                'purchase_totals' => [
                    'base_amount' => safepayTestMoney(),
                    'quote_amount' => safepayTestMoney(),
                ],
            ],
        ],

        'status' => [
            'errors' => [],
        ],
    ];
}

function safepayCompletedReport(): array
{
    return [
        'ok' => true,

        'data' => [
            'token' => 'track_test-001',
            'environment' => 'sandbox',
            'state' => 'TRACKER_ENDED',
            'mode' => 'payment',

            'client' => [
                'api_key' => 'test-public-key',
            ],

            'metadata' => [
                'order_id' => [
                    'value' => 'DOMNEX-TEST-001',
                ],
            ],

            'purchase_totals' => [
                'base_amount' => safepayTestMoney(),
                'quote_amount' => safepayTestMoney(),
            ],

            'charge' => [
                'token' => 'charge_test-001',
                'tracker' => 'track_test-001',
                'amount' => safepayTestMoney(),
                'balance' => safepayTestMoney(),

                'fees' => [
                    'currency' => 'PKR',
                    'amount' => 634,
                ],

                'tax' => [
                    'currency' => 'PKR',
                    'amount' => 44,
                ],

                'net' => [
                    'currency' => 'PKR',
                    'amount' => 9366,
                ],

                'capture' => [
                    'token' => 'capture_test-001',
                    'tracker' => 'track_test-001',
                    'attempt' => 'attempt_test-001',
                    'kind' => 'PAYMENT',
                    'totals' => safepayTestMoney(),
                ],
            ],

            'attempts' => [
                [
                    'token' => 'attempt_test-001',
                    'tracker' => 'track_test-001',
                    'is_success' => true,

                    'capture' => [
                        'token' => 'capture_test-001',
                    ],
                ],
            ],
        ],
    ];
}

function fakeSafepayFinancialResponses(array $report): void
{
    Http::fake([
        'https://sandbox.api.getsafepay.com/order/payments/v3/track_test-001/status' =>
            Http::response(
                safepayCompletedTracker(),
                200
            ),

        'https://sandbox.api.getsafepay.com/reporter/api/v2/payments/track_test-001' =>
            Http::response($report, 200),
    ]);
}

test('safepay confirms a fully captured payment', function () {
    fakeSafepayFinancialResponses(
        safepayCompletedReport()
    );

    $gateway = app(
        PaymentGatewayManager::class
    )->gateway('safepay');

    $result = $gateway->verifyPayment(
        safepayExpectedPayment()
    );

    expect($result['status'])->toBe('paid')
        ->and($result['details_verified'])->toBeTrue()
        ->and($result['payment_verified'])->toBeTrue()
        ->and($result['amount_minor'])->toBe(10000)
        ->and($result['currency'])->toBe('PKR')
        ->and($result['environment'])->toBe('sandbox')
        ->and(
            $result['financial_details']['captured_amount_minor']
        )->toBe(10000)
        ->and(
            $result['financial_details']['fee_amount_minor']
        )->toBe(634)
        ->and(
            $result['financial_details']['net_amount_minor']
        )->toBe(9366);

    Http::assertSentCount(2);
});

test('safepay rejects invalid financial reports', function (
    $field,
    $value
) {
    $report = safepayCompletedReport();

    data_set($report, $field, $value);

    fakeSafepayFinancialResponses($report);

    $gateway = app(
        PaymentGatewayManager::class
    )->gateway('safepay');

    expect(fn () => $gateway->verifyPayment(
        safepayExpectedPayment()
    ))->toThrow(PaymentGatewayException::class);

    Http::assertSentCount(2);

})->with([
    'unsuccessful report' => [
        'ok', false,
    ],

    'incorrect tracker' => [
        'data.token', 'track_wrong-001',
    ],

    'incorrect environment' => [
        'data.environment', 'production',
    ],

    'incorrect payment mode' => [
        'data.mode', 'instrument',
    ],

    'incorrect payment state' => [
        'data.state', 'TRACKER_STARTED',
    ],

    'incorrect merchant' => [
        'data.client.api_key', 'wrong-merchant',
    ],

    'incorrect internal reference' => [
        'data.metadata.order_id.value', 'WRONG-ORDER',
    ],

    'missing charge' => [
        'data.charge', null,
    ],

    'incorrect charge tracker' => [
        'data.charge.tracker', 'track_wrong-001',
    ],

    'missing capture' => [
        'data.charge.capture', null,
    ],

    'incorrect capture tracker' => [
        'data.charge.capture.tracker', 'track_wrong-001',
    ],

    'incorrect capture kind' => [
        'data.charge.capture.kind', 'INVALID',
    ],

    'incorrect charge amount' => [
        'data.charge.amount.amount', 5000,
    ],

    'incorrect capture amount' => [
        'data.charge.capture.totals.amount', 5000,
    ],

    'incorrect capture currency' => [
        'data.charge.capture.totals.currency', 'USD',
    ],

    'reduced charge balance' => [
        'data.charge.balance.amount', 5000,
    ],

    'incorrect report base amount' => [
        'data.purchase_totals.base_amount.amount', 5000,
    ],

    'incorrect report quote amount' => [
        'data.purchase_totals.quote_amount.amount', 5000,
    ],

    'missing capture attempt' => [
        'data.charge.capture.attempt', null,
    ],

    'unsuccessful attempt' => [
        'data.attempts.0.is_success', false,
    ],

    'incorrect attempt reference' => [
        'data.attempts.0.token', 'attempt_wrong-001',
    ],

    'incorrect attempt capture' => [
        'data.attempts.0.capture.token', 'capture_wrong-001',
    ],

    'incorrect attempt tracker' => [
        'data.attempts.0.tracker', 'track_wrong-001',
    ],
]);

test('safepay does not confirm payment when reporting fails', function () {
    Http::fake([
        'https://sandbox.api.getsafepay.com/order/payments/v3/track_test-001/status' =>
            Http::response(
                safepayCompletedTracker(),
                200
            ),

        'https://sandbox.api.getsafepay.com/reporter/api/v2/payments/track_test-001' =>
            Http::response([], 500),
    ]);

    $gateway = app(
        PaymentGatewayManager::class
    )->gateway('safepay');

    expect(fn () => $gateway->verifyPayment(
        safepayExpectedPayment()
    ))->toThrow(PaymentGatewayException::class);

    Http::assertSentCount(2);
});