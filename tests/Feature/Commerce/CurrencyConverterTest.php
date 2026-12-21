<?php

use App\Services\Commerce\CurrencyConverter;

beforeEach(function () {
    config([
        'commerce.pricing.usd_to_pkr_rate' => '285.00',
    ]);

    $this->converter = app(CurrencyConverter::class);
});

test('usd prices are converted into integer minor units', function () {
    expect($this->converter->toMinorUnits('12.99'))
        ->toBe(1299)
        ->and($this->converter->toMinorUnits('10'))
        ->toBe(1000)
        ->and($this->converter->toMinorUnits('0.01'))
        ->toBe(1);
});

test('usd minor units are converted into pkr minor units', function () {
    expect($this->converter->convertUsdToPkr(1299))
        ->toBe(370215);
});

test('currency conversion rounds to the nearest minor unit', function () {
    config([
        'commerce.pricing.usd_to_pkr_rate' => '285.50',
    ]);

    expect($this->converter->convertUsdToPkr(1))
        ->toBe(286);
});

test('currency conversion supports zero amounts', function () {
    expect($this->converter->convertUsdToPkr(0))
        ->toBe(0);
});

test('invalid monetary amounts are rejected', function ($amount) {
    expect(fn () => $this->converter->toMinorUnits($amount))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'negative' => '-10.00',
    'invalid string' => 'abc',
    'empty' => '',
    'excessive decimals' => '10.999',
    'scientific notation' => '1e3',
    'formatted price' => '1,000.00',
]);

test('invalid exchange rates are rejected', function ($rate) {
    config([
        'commerce.pricing.usd_to_pkr_rate' => $rate,
    ]);

    expect(fn () => $this->converter->usdToPkrRate())
        ->toThrow(RuntimeException::class);
})->with([
    'missing' => null,
    'zero' => '0',
    'negative' => '-285',
    'invalid' => 'abc',
    'empty' => '',
]);

test('negative conversion amounts are rejected', function () {
    expect(fn () => $this->converter->convertUsdToPkr(-100))
        ->toThrow(InvalidArgumentException::class);
});