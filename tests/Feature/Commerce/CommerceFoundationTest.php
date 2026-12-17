<?php

use App\Enums\CommerceEnvironment;
use App\Enums\CommerceItemType;
use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function createCommerceTestOrder(User $user): Order
{
    return Order::forceCreate([
        'uuid' => (string) Str::uuid(),
        'order_number' => 'DOM-'.Str::uuid(),
        'checkout_key' => (string) Str::uuid(),
        'user_id' => $user->id,
        'environment' => CommerceEnvironment::Sandbox,
        'status' => OrderStatus::Pending,
        'currency' => 'PKR',
        'subtotal_minor' => 10000,
        'discount_minor' => 0,
        'tax_minor' => 0,
        'total_minor' => 10000,
        'billing_details' => [
            'name' => 'Test Customer',
            'email' => 'commerce@example.com',
        ],
    ]);
}

function commerceTestPaymentData(Order $order): array
{
    return [
        'uuid' => (string) Str::uuid(),
        'order_id' => $order->id,
        'reference' => 'PAY-'.Str::uuid(),
        'gateway' => 'safepay',
        'environment' => CommerceEnvironment::Sandbox,
        'provider_reference' => 'track_test-001',
        'status' => PaymentStatus::Pending,
        'currency' => 'PKR',
        'amount_minor' => 10000,
    ];
}

test('customer can have a persistent cart', function () {
    $user = User::factory()->create();

    $cart = Cart::forceCreate([
        'user_id' => $user->id,
        'currency' => 'USD',
    ]);

    expect($user->cart->id)->toBe($cart->id)
        ->and($cart->user->id)->toBe($user->id);
});

test('customer cannot have duplicate carts', function () {
    $user = User::factory()->create();

    Cart::forceCreate([
        'user_id' => $user->id,
        'currency' => 'USD',
    ]);

    expect(fn () => Cart::forceCreate([
        'user_id' => $user->id,
        'currency' => 'USD',
    ]))->toThrow(QueryException::class);
});

test('cart supports domain registration items', function () {
    $user = User::factory()->create();

    $cart = Cart::forceCreate([
        'user_id' => $user->id,
        'currency' => 'USD',
    ]);

    $item = CartItem::forceCreate([
        'cart_id' => $cart->id,
        'item_type' => CommerceItemType::DomainRegistration,
        'item_key' => 'domain:example.com',
        'domain_name' => 'example.com',
        'description' => 'example.com registration',
        'period_months' => 12,
        'unit_price_minor' => 1299,
    ]);

    expect($cart->items()->count())->toBe(1)
        ->and($item->fresh()->item_type)
        ->toBe(CommerceItemType::DomainRegistration)
        ->and($item->fresh()->unit_price_minor)->toBe(1299);
});

test('duplicate domain cart items are rejected', function () {
    $user = User::factory()->create();

    $cart = Cart::forceCreate([
        'user_id' => $user->id,
        'currency' => 'USD',
    ]);

    $data = [
        'cart_id' => $cart->id,
        'item_type' => CommerceItemType::DomainRegistration,
        'item_key' => 'domain:example.com',
        'domain_name' => 'example.com',
        'description' => 'example.com registration',
        'period_months' => 12,
        'unit_price_minor' => 1299,
    ];

    CartItem::forceCreate($data);

    expect(fn () => CartItem::forceCreate($data))
        ->toThrow(QueryException::class);
});

test('order belongs to its customer', function () {
    $user = User::factory()->create();

    $order = createCommerceTestOrder($user);

    expect($order->user->id)->toBe($user->id)
        ->and($user->orders()->count())->toBe(1)
        ->and($order->fresh()->status)->toBe(OrderStatus::Pending);
});

test('order billing details are encrypted and hidden', function () {
    $user = User::factory()->create();

    $order = createCommerceTestOrder($user);

    $raw = DB::table('orders')
        ->where('id', $order->id)
        ->value('billing_details');

    expect($raw)->not->toContain('commerce@example.com')
        ->and($order->fresh()->billing_details['email'])
        ->toBe('commerce@example.com')
        ->and($order->toArray())
        ->not->toHaveKey('billing_details');
});

test('order items maintain independent fulfillment status', function () {
    $order = createCommerceTestOrder(
        User::factory()->create()
    );

    $item = OrderItem::forceCreate([
        'order_id' => $order->id,
        'item_type' => CommerceItemType::DomainRegistration,
        'item_key' => 'domain:example.com',
        'domain_name' => 'example.com',
        'description' => 'example.com registration',
        'period_months' => 12,
        'currency' => 'PKR',
        'unit_price_minor' => 10000,
        'total_minor' => 10000,
        'provider' => 'dynadot',
        'fulfillment_status' => FulfillmentStatus::Pending,
    ]);

    expect($order->items()->count())->toBe(1)
        ->and($item->fresh()->fulfillment_status)
        ->toBe(FulfillmentStatus::Pending);
});

test('an order can have multiple payment attempts', function () {
    $order = createCommerceTestOrder(
        User::factory()->create()
    );

    Payment::forceCreate(
        commerceTestPaymentData($order)
    );

    Payment::forceCreate([
        ...commerceTestPaymentData($order),
        'provider_reference' => 'track_test-002',
    ]);

    expect($order->payments()->count())->toBe(2);
});

test('duplicate provider payment references are rejected', function () {
    $order = createCommerceTestOrder(
        User::factory()->create()
    );

    Payment::forceCreate(
        commerceTestPaymentData($order)
    );

    expect(fn () => Payment::forceCreate(
        commerceTestPaymentData($order)
    ))->toThrow(QueryException::class);
});

test('payment verification details are encrypted and hidden', function () {
    $order = createCommerceTestOrder(
        User::factory()->create()
    );

    $payment = Payment::forceCreate([
        ...commerceTestPaymentData($order),
        'verification_details' => [
            'verification_marker' => 'test-private-value',
        ],
    ]);

    $raw = DB::table('payments')
        ->where('id', $payment->id)
        ->value('verification_details');

    expect($raw)->not->toContain('test-private-value')
        ->and($payment->fresh()->verification_details)
        ->toBe(['verification_marker' => 'test-private-value'])
        ->and($payment->toArray())
        ->not->toHaveKey('verification_details');
});

test('payment status and environment are cast correctly', function () {
    $order = createCommerceTestOrder(
        User::factory()->create()
    );

    $payment = Payment::forceCreate(
        commerceTestPaymentData($order)
    )->fresh();

    expect($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->environment)
        ->toBe(CommerceEnvironment::Sandbox)
        ->and($payment->amount_minor)->toBe(10000);
});

test('deleting a customer preserves financial records', function () {
    $user = User::factory()->create();

    $order = createCommerceTestOrder($user);

    $payment = Payment::forceCreate(
        commerceTestPaymentData($order)
    );

    $user->delete();

    expect($order->fresh()->user_id)->toBeNull()
        ->and($payment->fresh()->order_id)->toBe($order->id);
});
