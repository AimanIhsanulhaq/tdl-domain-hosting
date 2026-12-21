<?php

use App\Enums\CommerceItemType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Commerce\DomainPricingService;
use App\Services\Payments\SafepayGateway;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Http;

function checkoutCustomer(string $role = 'customer'): User
{
    $user = User::factory()->create(['account_status' => 'active']);
    $user->assignRole($role);
    return $user;
}

function checkoutCart(User $user): Cart
{
    $cart = Cart::forceCreate(['user_id' => $user->id, 'currency' => 'PKR']);
    CartItem::forceCreate([
        'cart_id' => $cart->id,
        'item_type' => CommerceItemType::DomainRegistration,
        'item_key' => 'domain_registration:example.com',
        'domain_name' => 'example.com',
        'description' => 'Domain registration',
        'period_months' => 12,
        'unit_price_minor' => 397290,
        'renewal_price_minor' => 397290,
        'price_checked_at' => now(),
    ]);
    return $cart;
}

function checkoutQuote(int $amount = 397290): array
{
    return [
        'example.com' => [
            'domain_name' => 'example.com',
            'currency' => 'PKR',
            'period_months' => 12,
            'unit_price_minor' => $amount,
            'renewal_price_minor' => 397290,
            'provider' => 'dynadot',
            'provider_currency' => 'USD',
            'provider_cost_minor' => 1162,
            'exchange_rate' => '285.00',
            'price_checked_at' => now(),
        ],
    ];
}

function checkoutBilling(string $key): array
{
    return [
        'checkout_key' => $key,
        'first_name' => 'Test',
        'last_name' => 'Customer',
        'email' => 'test@example.com',
        'phone' => '+923001234567',
        'address_line1' => 'Example Street',
        'city' => 'Sialkot',
        'state' => 'Punjab',
        'postal_code' => '51310',
        'country' => 'PK',
        'agree' => '1',
    ];
}

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    config([
        'commerce.environment' => 'sandbox',
        'services.safepay.environment' => 'sandbox',
        'payments.default' => 'safepay',
        'payments.gateways.safepay.enabled' => true,
    ]);
    Http::preventStrayRequests();
});

it('creates a durable sandbox order before starting hosted checkout and ignores client amounts', function (): void {
    $customer = checkoutCustomer();
    $cart = checkoutCart($customer);
    $quote = checkoutQuote();
    $this->mock(DomainPricingService::class)
        ->shouldReceive('quotes')->twice()->with(['example.com'])->andReturn($quote);

    $url = 'https://sandbox.api.getsafepay.com/embedded?tracker=track_test';
    $this->mock(SafepayGateway::class)->shouldReceive('createCheckout')->once()
        ->andReturnUsing(function (array $data) use ($url): array {
            $payment = Payment::query()->sole();
            expect($payment->status)->toBe(PaymentStatus::Processing)
                ->and($data['amount_minor'])->toBe(397290)
                ->and($data['reference'])->toBe($payment->reference);

            return [
                'gateway' => 'safepay',
                'reference' => $data['reference'],
                'provider_reference' => 'track_test',
                'checkout_url' => $url,
                'amount_minor' => $data['amount_minor'],
                'currency' => 'PKR',
                'status' => 'pending',
            ];
        });

    $this->actingAs($customer)->get(route('customer.checkout.review'))->assertOk();
    $key = session('domnex.checkout.review.key');

    $this->post(route('customer.checkout.store'), [
        ...checkoutBilling($key),
        'amount_minor' => 1,
        'currency' => 'USD',
    ])->assertRedirect($url);

    $order = Order::query()->sole();
    $payment = Payment::query()->sole();

    expect($order->status)->toBe(OrderStatus::PaymentProcessing)
        ->and($order->total_minor)->toBe(397290)
        ->and($order->user_id)->toBe($customer->id)
        ->and($order->billing_details['email'])->toBe('test@example.com')
        ->and($order->items()->count())->toBe(1)
        ->and($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->provider_reference)->toBe('track_test')
        ->and($payment->paid_at)->toBeNull()
        ->and($cart->items()->count())->toBe(0);

    expect(ActivityLog::query()->where('event', 'order.created')->count())->toBe(1);
    expect(ActivityLog::query()->where('event', 'payment.checkout_created')->count())->toBe(1);

    // Replay uses the existing order, not a new provider request.
    $this->post(route('customer.checkout.store'), ['checkout_key' => $key])
        ->assertRedirect(route('customer.orders.show', $order->uuid));

    expect(Order::count())->toBe(1)->and(Payment::count())->toBe(1);

    // Browser success parameters cannot modify financial state.
    $this->get(route('customer.orders.show', $order->uuid) . '?payment_verified=1&status=paid')
        ->assertOk()->assertSee('Awaiting payment verification');
    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending);
    expect($order->fresh()->status)->toBe(OrderStatus::PaymentProcessing);

    $other = checkoutCustomer();
    $this->actingAs($other)->get(route('customer.orders.show', $order->uuid))->assertNotFound();
});

it('requires a new review after a price change and preserves the cart', function (): void {
    $customer = checkoutCustomer();
    $cart = checkoutCart($customer);
    $this->mock(DomainPricingService::class)->shouldReceive('quotes')->twice()
        ->andReturn(checkoutQuote(), checkoutQuote(400000));
    $this->mock(SafepayGateway::class)->shouldNotReceive('createCheckout');

    $this->actingAs($customer)->get(route('customer.checkout.review'))->assertOk();
    $this->post(route('customer.checkout.store'), checkoutBilling(session('domnex.checkout.review.key')))
        ->assertRedirect(route('customer.checkout.review'))->assertSessionHasErrors('checkout');

    expect(Order::count())->toBe(0)->and($cart->items()->count())->toBe(1);
});

it('preserves the order and flags uncertain gateway initiation without retrying', function (): void {
    $customer = checkoutCustomer();
    $cart = checkoutCart($customer);
    $this->mock(DomainPricingService::class)->shouldReceive('quotes')->twice()->andReturn(checkoutQuote());
    $this->mock(SafepayGateway::class)->shouldReceive('createCheckout')->once()
        ->andThrow(new RuntimeException('Simulated transport failure'));

    $this->actingAs($customer)->get(route('customer.checkout.review'))->assertOk();
    $key = session('domnex.checkout.review.key');
    $response = $this->post(route('customer.checkout.store'), checkoutBilling($key));
    $order = Order::query()->sole();

    $response->assertRedirect(route('customer.orders.show', $order->uuid));
    expect(Payment::query()->sole()->status)->toBe(PaymentStatus::Unknown)
        ->and($order->status)->toBe(OrderStatus::PaymentProcessing)
        ->and($cart->items()->count())->toBe(0);

    $this->post(route('customer.checkout.store'), ['checkout_key' => $key])
        ->assertRedirect(route('customer.orders.show', $order->uuid));
    expect(Payment::count())->toBe(1);
});

it('rolls back local checkout if an audit record cannot be saved', function (): void {
    $customer = checkoutCustomer();
    $cart = checkoutCart($customer);
    $this->mock(DomainPricingService::class)->shouldReceive('quotes')->twice()->andReturn(checkoutQuote());
    $this->mock(AuditLogger::class)->shouldReceive('log')->once()->andThrow(new RuntimeException('Audit write failed'));
    $this->mock(SafepayGateway::class)->shouldNotReceive('createCheckout');

    $this->actingAs($customer)->get(route('customer.checkout.review'))->assertOk();
    $this->post(route('customer.checkout.store'), checkoutBilling(session('domnex.checkout.review.key')))
        ->assertStatus(500);

    expect(Order::count())->toBe(0)->and(Payment::count())->toBe(0)
        ->and($cart->items()->count())->toBe(1);
});

it('rejects a changed cart snapshot before creating an order', function (): void {
    $customer = checkoutCustomer();
    $cart = checkoutCart($customer);
    $this->mock(DomainPricingService::class)->shouldReceive('quotes')->twice()->andReturn(checkoutQuote());
    $this->mock(SafepayGateway::class)->shouldNotReceive('createCheckout');

    $this->actingAs($customer)->get(route('customer.checkout.review'))->assertOk();
    $key = session('domnex.checkout.review.key');
    $cart->items()->delete();

    $this->post(route('customer.checkout.store'), checkoutBilling($key))
        ->assertSessionHasErrors('checkout');
    expect(Order::count())->toBe(0)->and(Payment::count())->toBe(0);
});

it('requires active verified customer authorization for checkout', function (): void {
    $this->get(route('customer.checkout.review'))->assertRedirect(route('login'));
    $this->actingAs(checkoutCustomer('admin'))->get(route('customer.checkout.review'))->assertForbidden();
    $this->actingAs(checkoutCustomer('support-staff'))->get(route('customer.checkout.review'))->assertForbidden();
});

it('blocks checkout outside sandbox', function (): void {
    $customer = checkoutCustomer();
    checkoutCart($customer);
    config(['commerce.environment' => 'production']);
    $this->mock(DomainPricingService::class)->shouldNotReceive('quotes');
    $this->actingAs($customer)->get(route('customer.checkout.review'))->assertStatus(503);
    expect(Order::count())->toBe(0)->and(Payment::count())->toBe(0);
});
