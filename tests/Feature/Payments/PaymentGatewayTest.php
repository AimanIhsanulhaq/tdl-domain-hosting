<?php

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentGatewayException;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Payments\SafepayGateway;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();

    config([
        'payments.default' => 'safepay',
        'payments.gateways.safepay.enabled' => true,
        'payments.gateways.safepay.driver' => SafepayGateway::class,
        'payments.gateways.safepay.currencies' => ['PKR'],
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

test('unfinished checkout operations fail safely', function () {
    $gateway = app(PaymentGatewayManager::class)->gateway();

    $gateway->createCheckout([
        'reference' => 'TEST-PAY-003',
        'amount_minor' => 10000,
        'currency' => 'PKR',
    ]);

})->throws(
    PaymentGatewayException::class,
    'Safepay checkout integration is not yet enabled.'
);

test('unfinished payment verification fails safely', function () {
    app(PaymentGatewayManager::class)
        ->gateway()
        ->verifyPayment([]);

})->throws(PaymentGatewayException::class);

test('unfinished refund operations fail safely', function () {
    app(PaymentGatewayManager::class)
        ->gateway()
        ->refundPayment([]);

})->throws(PaymentGatewayException::class);