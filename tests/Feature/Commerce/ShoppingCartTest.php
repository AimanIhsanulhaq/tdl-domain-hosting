<?php

use App\Enums\CommerceItemType;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use App\Services\Commerce\CartService;
use App\Services\DynadotService;

beforeEach(function () {
    config([
        'commerce.currency' => 'PKR',
        'commerce.pricing.usd_to_pkr_rate' => '285.00',
        'commerce.cart.max_items' => 20,
    ]);

    $this->customer = User::factory()->create();

    $this->customer->assignRole('customer');
});

function shoppingCartQuote(
    string $domain,
    bool $available = true
): array {
    return [
        'domain' => $domain,
        'available' => $available,
        'status' => $available ? 'available' : 'registered',

        'provider_currency' => 'USD',
        'provider_registration_cost' => '10.83',
        'provider_renewal_cost' => '13.33',

        'registration_price' => '12.99',
        'renewal_price' => '15.99',

        'currency' => 'USD',
        'pricing_available' => $available,
    ];
}

test('customer can add a domain to their persistent cart', function () {
    $this->mock(DynadotService::class)
        ->shouldReceive('freshQuotes')
        ->once()
        ->with(['example.com'])
        ->andReturn([
            'example.com' => shoppingCartQuote('example.com'),
        ]);

    $this->actingAs($this->customer)
        ->post(route('customer.cart.domains.store'), [
            'domain' => 'example.com',
        ])
        ->assertRedirect(route('customer.cart.index'));

    $cart = Cart::where('user_id', $this->customer->id)
        ->firstOrFail();

    $item = $cart->items()->firstOrFail();

    expect($cart->currency)->toBe('PKR')
        ->and($item->domain_name)->toBe('example.com')
        ->and($item->unit_price_minor)->toBe(370215)
        ->and($item->renewal_price_minor)->toBe(455715)
        ->and($item->item_type)
        ->toBe(CommerceItemType::DomainRegistration);
});

test('browser supplied prices are ignored', function () {
    $this->mock(DynadotService::class)
        ->shouldReceive('freshQuotes')
        ->once()
        ->andReturn([
            'example.com' => shoppingCartQuote('example.com'),
        ]);

    $this->actingAs($this->customer)
        ->post(route('customer.cart.domains.store'), [
            'domain' => 'example.com',
            'unit_price_minor' => 1,
            'currency' => 'USD',
            'exchange_rate' => '0.01',
        ])
        ->assertRedirect(route('customer.cart.index'));

    expect(CartItem::firstOrFail()->unit_price_minor)
        ->toBe(370215);
});

test('adding the same domain twice does not duplicate cart items', function () {
    $this->mock(DynadotService::class)
        ->shouldReceive('freshQuotes')
        ->once()
        ->andReturn([
            'example.com' => shoppingCartQuote('example.com'),
        ]);

    $service = app(CartService::class);

    $first = $service->addDomain(
        $this->customer,
        'example.com'
    );

    $second = $service->addDomain(
        $this->customer,
        'EXAMPLE.COM'
    );

    expect($first->id)->toBe($second->id)
        ->and(CartItem::count())->toBe(1);
});

test('unavailable domains cannot be added to cart', function () {
    $this->mock(DynadotService::class)
        ->shouldReceive('freshQuotes')
        ->once()
        ->andReturn([
            'example.com' => shoppingCartQuote(
                'example.com',
                false
            ),
        ]);

    $this->actingAs($this->customer)
        ->post(route('customer.cart.domains.store'), [
            'domain' => 'example.com',
        ])
        ->assertSessionHasErrors('domain');

    expect(CartItem::count())->toBe(0);
});

test('guests cannot add domains to cart', function () {
    $this->post(route('customer.cart.domains.store'), [
        'domain' => 'example.com',
    ])->assertRedirect(route('login'));

    expect(CartItem::count())->toBe(0);
});

test('administrators cannot use customer cart routes', function () {
    $admin = User::factory()->create();

    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get(route('customer.cart.index'))
        ->assertForbidden();
});

test('customer can remove their own cart item', function () {
    $this->mock(DynadotService::class)
        ->shouldReceive('freshQuotes')
        ->once()
        ->andReturn([
            'example.com' => shoppingCartQuote('example.com'),
        ]);

    $item = app(CartService::class)->addDomain(
        $this->customer,
        'example.com'
    );

    $this->actingAs($this->customer)
        ->delete(route('customer.cart.items.destroy', $item->id))
        ->assertRedirect(route('customer.cart.index'));

    expect(CartItem::find($item->id))->toBeNull();
});

test('customer cannot remove another customers cart item', function () {
    $otherCustomer = User::factory()->create();

    $otherCustomer->assignRole('customer');

    $this->mock(DynadotService::class)
        ->shouldReceive('freshQuotes')
        ->once()
        ->andReturn([
            'example.com' => shoppingCartQuote('example.com'),
        ]);

    $item = app(CartService::class)->addDomain(
        $otherCustomer,
        'example.com'
    );

    $this->actingAs($this->customer)
        ->delete(route('customer.cart.items.destroy', $item->id))
        ->assertNotFound();

    expect(CartItem::find($item->id))->not->toBeNull();
});

test('empty cart has zero total', function () {
    $summary = app(CartService::class)
        ->summary($this->customer);

    expect($summary['item_count'])->toBe(0)
        ->and($summary['total_minor'])->toBe(0)
        ->and($summary['currency'])->toBe('PKR');
});

test('cart item limit is enforced', function () {
    config(['commerce.cart.max_items' => 1]);

    $this->mock(DynadotService::class)
        ->shouldReceive('freshQuotes')
        ->twice()
        ->andReturn(
            ['example.com' => shoppingCartQuote('example.com')],
            ['example.net' => shoppingCartQuote('example.net')]
        );

    $service = app(CartService::class);

    $service->addDomain($this->customer, 'example.com');

    expect(fn () => $service->addDomain(
        $this->customer,
        'example.net'
    ))->toThrow(
        \Illuminate\Validation\ValidationException::class
    );

    expect(CartItem::count())->toBe(1);
});

test('internal provider pricing is excluded from public results', function () {
    $result = \App\Services\Commerce\PublicDomainResult::format(
        shoppingCartQuote('example.com')
    );

    expect($result)
        ->not->toHaveKey('provider_registration_cost')
        ->not->toHaveKey('provider_renewal_cost')
        ->not->toHaveKey('provider_currency')
        ->toHaveKey('registration_price')
        ->toHaveKey('renewal_price');
});

test('customer can view an empty shopping cart', function () {
    $this->actingAs($this->customer)
        ->get(route('customer.cart.index'))
        ->assertOk()
        ->assertSee('Your cart is empty');
});