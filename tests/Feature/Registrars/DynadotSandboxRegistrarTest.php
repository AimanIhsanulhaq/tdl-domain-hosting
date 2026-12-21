<?php

use App\Exceptions\RegistrarException;
use App\Services\Registrars\DynadotSandboxRegistrar;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function registrarQuery(Request $request): array
{
    parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

    return $query;
}

function registrarContact(): array
{
    return [
        'name' => 'Sandbox Customer',
        'email' => 'sandbox@example.test',
        'phonecc' => '92',
        'phonenum' => '3001234567',
        'address1' => 'Fictional Test Address',
        'city' => 'Test City',
        'state' => 'Test State',
        'zip' => '54000',
        'country' => 'PK',
    ];
}

function registrarBalanceResponse(): array
{
    return ['GetAccountBalanceResponse' => [
        'ResponseCode' => 0,
        'Status' => 'success',
        'BalanceList' => [
            ['Currency' => 'USD', 'Amount' => '10000.00'],
        ],
    ]];
}

function registrarSearchResponse(string $available = 'yes'): array
{
    $row = ['DomainName' => 'domnex-test.com', 'Available' => $available];

    if ($available === 'yes') {
        $row['Price'] = '10.00 in USD and domain is not premium';
    }

    return ['SearchResponse' => ['ResponseCode' => '0', 'SearchResults' => [$row]]];
}

beforeEach(function (): void {
    config([
        'commerce.environment' => 'sandbox',
        'services.dynadot.api_key' => 'fake-live-key',
        'registrar.dynadot.sandbox_enabled' => true,
        'registrar.dynadot.sandbox_api_key' => 'fake-sandbox-key',
        'registrar.dynadot.sandbox_writes_enabled' => false,
    ]);
    Http::preventStrayRequests();
});

it('reads the sandbox balance without using the live key', function (): void {
    Http::fake(['https://api-sandbox.dynadot.com/*' => Http::response(registrarBalanceResponse())]);

    expect(app(DynadotSandboxRegistrar::class)->balances())->toBe(['USD' => '10000.00']);
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool =>
        $request->method() === 'GET'
        && parse_url($request->url(), PHP_URL_HOST) === 'api-sandbox.dynadot.com'
        && parse_url($request->url(), PHP_URL_PATH) === '/api3.json'
        && registrarQuery($request) === [
            'key' => 'fake-sandbox-key',
            'command' => 'get_account_balance',
        ]
    );
});

it('performs a fresh exact search and preserves provider price evidence', function (): void {
    Http::fake(['https://api-sandbox.dynadot.com/*' => Http::response(registrarSearchResponse())]);

    $registrar = app(DynadotSandboxRegistrar::class);
    expect($registrar->search('domnex-test.com'))->toBe([
        'domain' => 'domnex-test.com',
        'available' => true,
        'price_text' => '10.00 in USD and domain is not premium',
        'environment' => 'sandbox',
    ]);
    $registrar->search('domnex-test.com');
    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => registrarQuery($request) === [
        'key' => 'fake-sandbox-key',
        'command' => 'search',
        'domain0' => 'domnex-test.com',
        'show_price' => '1',
        'currency' => 'USD',
    ]);
});

it('distinguishes unavailable domains from malformed or failed requests', function (): void {
    Http::fake(['https://api-sandbox.dynadot.com/*' => Http::response(registrarSearchResponse('no'))]);
    expect(app(DynadotSandboxRegistrar::class)->search('domnex-test.com'))->toBe([
        'domain' => 'domnex-test.com',
        'available' => false,
        'price_text' => null,
        'environment' => 'sandbox',
    ]);
});

it('rejects unexpected search evidence', function (string $kind): void {
    $fixture = registrarSearchResponse();
    match ($kind) {
        'wrong domain' => $fixture['SearchResponse']['SearchResults'][0]['DomainName'] = 'other.com',
        'missing price' => $fixture['SearchResponse']['SearchResults'][0]['Price'] = null,
        'unknown availability' => $fixture['SearchResponse']['SearchResults'][0]['Available'] = 'unknown',
        'provider error' => $fixture['SearchResponse']['ResponseCode'] = -1,
        'busy' => $fixture['SearchResponse']['SearchResults'][0]['Status'] = 'system_busy',
    };
    Http::fake(['https://api-sandbox.dynadot.com/*' => Http::response($fixture)]);
    expect(fn () => app(DynadotSandboxRegistrar::class)->search('domnex-test.com'))
        ->toThrow(RegistrarException::class);
})->with(['wrong domain', 'missing price', 'unknown availability', 'provider error', 'busy']);

it('blocks sandbox calls when configuration is unsafe', function (string $key, mixed $value): void {
    config([$key => $value]);
    Http::fake();
    expect(fn () => app(DynadotSandboxRegistrar::class)->balances())->toThrow(RegistrarException::class);
    Http::assertNothingSent();
})->with([
    ['commerce.environment', 'production'],
    ['registrar.dynadot.sandbox_enabled', false],
    ['registrar.dynadot.sandbox_api_key', null],
    ['registrar.dynadot.sandbox_api_key', 'fake-live-key'],
]);

it('rejects unsupported domains before API transmission', function (string $domain): void {
    Http::fake();
    expect(fn () => app(DynadotSandboxRegistrar::class)->search($domain))->toThrow(RegistrarException::class);
    Http::assertNothingSent();
})->with(['brand.pk', 'brand.co.uk', 'xn--example.com', 'https://brand.com', 'brand-.com']);

it('blocks contact creation and registration by default', function (): void {
    Http::fake();
    $registrar = app(DynadotSandboxRegistrar::class);
    expect(fn () => $registrar->createContact(registrarContact()))->toThrow(RegistrarException::class);
    expect(fn () => $registrar->register('domnex-test.com', '12345'))->toThrow(RegistrarException::class);
    Http::assertNothingSent();
});

it('maps a validated sandbox contact and only returns its ID', function (): void {
    config(['registrar.dynadot.sandbox_writes_enabled' => true]);
    Http::fake(['https://api-sandbox.dynadot.com/*' => Http::response([
        'CreateContactResponse' => [
            'ResponseCode' => '0', 'Status' => 'success',
            'CreateContactContent' => ['ContactId' => '12345'],
        ],
    ])]);

    $contact = registrarContact();
    expect(app(DynadotSandboxRegistrar::class)->createContact([
        ...$contact,
        'key' => 'must-not-override',
        'command' => 'must-not-override',
    ]))->toBe('12345');

    Http::assertSentCount(1);
    Http::assertSent(function (Request $request) use ($contact): bool {
        $actual = registrarQuery($request);

        $expected = [
            'key' => 'fake-sandbox-key',
            'command' => 'create_contact',
            ...$contact,
        ];

        ksort($actual);
        ksort($expected);

        return $actual === $expected;
    });
});

it('rejects an invalid or missing contact ID returned after submission', function (): void {
    config(['registrar.dynadot.sandbox_writes_enabled' => true]);
    Http::fake(['https://api-sandbox.dynadot.com/*' => Http::response([
        'CreateContactResponse' => [
            'ResponseCode' => 0, 'Status' => 'success',
            'CreateContactContent' => ['ContactId' => '0'],
        ],
    ])]);
    expect(fn () => app(DynadotSandboxRegistrar::class)->createContact(registrarContact()))
        ->toThrow(RegistrarException::class, 'Sandbox contact creation outcome is uncertain.');
    Http::assertSentCount(1);
});

it('rejects invalid registrar contact fields without a provider request', function (): void {
    config(['registrar.dynadot.sandbox_writes_enabled' => true]);
    Http::fake();
    expect(fn () => app(DynadotSandboxRegistrar::class)->createContact([
        ...registrarContact(), 'phonecc' => '+92',
    ]))->toThrow(RegistrarException::class);
    Http::assertNothingSent();
});

it('submits only a one-year sandbox registration with all customer contact roles', function (): void {
    config(['registrar.dynadot.sandbox_writes_enabled' => true]);
    Http::fake(['https://api-sandbox.dynadot.com/*' => Http::response([
        'RegisterResponse' => [
            'ResponseCode' => 0, 'Status' => 'success',
            'DomainName' => 'domnex-test.com', 'Expiration' => 1839999999000,
        ],
    ])]);

    expect(app(DynadotSandboxRegistrar::class)->register('domnex-test.com', '12345'))->toBe([
        'domain' => 'domnex-test.com',
        'environment' => 'sandbox',
        'acknowledged' => true,
        'expires_at_ms' => 1839999999000,
    ]);
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => registrarQuery($request) === [
        'key' => 'fake-sandbox-key', 'command' => 'register', 'domain' => 'domnex-test.com',
        'duration' => '1', 'currency' => 'USD', 'registrant_contact' => '12345',
        'admin_contact' => '12345', 'technical_contact' => '12345', 'billing_contact' => '12345',
    ]);
});

it('treats a mismatched registration acknowledgement as uncertain without repeating the write', function (): void {
    config(['registrar.dynadot.sandbox_writes_enabled' => true]);
    Http::fake(['https://api-sandbox.dynadot.com/*' => Http::response([
        'RegisterResponse' => [
            'ResponseCode' => 0, 'Status' => 'success',
            'DomainName' => 'other.com', 'Expiration' => 1839999999000,
        ],
    ])]);
    expect(fn () => app(DynadotSandboxRegistrar::class)->register('domnex-test.com', '12345'))
        ->toThrow(RegistrarException::class, 'Sandbox registration outcome is uncertain.');
    Http::assertSentCount(1);
});

it('does not retry or expose credentials after an ambiguous transport failure', function (): void {
    config(['registrar.dynadot.sandbox_writes_enabled' => true]);
    $attempts = 0;
    Http::fake(function () use (&$attempts) {
        $attempts++;
        throw new ConnectionException('Sensitive URL fake-sandbox-key');
    });

    try {
        app(DynadotSandboxRegistrar::class)->register('domnex-test.com', '12345');
        $this->fail('An uncertain write must not report success.');
    } catch (RegistrarException $exception) {
        expect($exception->getMessage())->toBe('Sandbox registrar write outcome is uncertain.')
            ->and($exception->getPrevious())->toBeNull()
            ->and($attempts)->toBe(1);
    }
});

it('does not follow a provider redirect', function (): void {
    Http::fake(['https://api-sandbox.dynadot.com/*' => Http::response('', 302, [
        'Location' => 'https://api.dynadot.com/api3.json',
    ])]);
    expect(fn () => app(DynadotSandboxRegistrar::class)->balances())->toThrow(RegistrarException::class);
    Http::assertSentCount(1);
});

it('reads back exact domain and contact identity with millisecond dates', function (): void {
    Http::fake(['https://api-sandbox.dynadot.com/*' => Http::response([
        'DomainInfoResponse' => [
            'ResponseCode' => 0, 'Status' => 'success',
            'DomainInfo' => [
                'Name' => 'domnex-test.com',
                'Expiration' => '1839999999000',
                'Registration' => '1808463999000',
                'Status' => 'active',
                'Whois' => [
                    'Registrant' => ['ContactId' => '12345'],
                    'Admin' => ['ContactId' => '12345'],
                    'Technical' => ['ContactId' => '12345'],
                    'Billing' => ['ContactId' => '12345'],
                ],
                'Note' => 'This field must not be returned',
            ],
        ],
    ])]);
    expect(app(DynadotSandboxRegistrar::class)->domainInfo('domnex-test.com'))->toBe([
        'domain' => 'domnex-test.com', 'environment' => 'sandbox', 'status' => 'active',
        'registered_at_ms' => 1808463999000, 'expires_at_ms' => 1839999999000,
        'contacts' => [
            'registrant' => '12345', 'admin' => '12345',
            'technical' => '12345', 'billing' => '12345',
        ],
    ]);
});

it('runs the connectivity command using only read-only commands', function (): void {
    Http::fake(function (Request $request) {
        return match (registrarQuery($request)['command']) {
            'get_account_balance' => Http::response(registrarBalanceResponse()),
            'search' => Http::response(registrarSearchResponse()),
            default => throw new RuntimeException('Unexpected provider command.'),
        };
    });
    $this->artisan('domnex:check-dynadot-sandbox', ['domain' => 'domnex-test.com'])
        ->expectsOutput('Dynadot sandbox connection verified.')
        ->expectsOutput('No contacts, orders, registrations or charges were created.')
        ->assertSuccessful();
    Http::assertSentCount(2);
});
