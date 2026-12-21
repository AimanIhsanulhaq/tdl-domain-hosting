<?php

use App\Enums\CommerceEnvironment;
use App\Enums\CommerceItemType;
use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Payments\PaymentReconciliationService;
use App\Services\Payments\SafepayGateway;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

function reconciliationCustomer(string $role = 'customer'): User
{
    $user = User::factory()->create(['account_status' => 'active']);
    $user->assignRole($role);
    return $user;
}

function reconciliationOrder(User $user): Order
{
    $uuid = (string) Str::uuid();
    $order = Order::forceCreate([
        'uuid' => $uuid,
        'order_number' => 'DOM-'.$uuid,
        'checkout_key' => (string) Str::uuid(),
        'user_id' => $user->id,
        'environment' => CommerceEnvironment::Sandbox,
        'status' => OrderStatus::PaymentProcessing,
        'currency' => 'PKR',
        'subtotal_minor' => 397290,
        'discount_minor' => 0,
        'tax_minor' => 0,
        'total_minor' => 397290,
        'billing_details' => ['first_name' => 'Test'],
    ]);

    OrderItem::forceCreate([
        'order_id' => $order->id,
        'item_type' => CommerceItemType::DomainRegistration,
        'item_key' => 'domain_registration:example.com',
        'domain_name' => 'example.com',
        'description' => 'Domain registration',
        'period_months' => 12,
        'currency' => 'PKR',
        'unit_price_minor' => 397290,
        'total_minor' => 397290,
        'provider' => 'dynadot',
        'fulfillment_status' => FulfillmentStatus::Pending,
    ]);

    Payment::forceCreate([
        'uuid' => (string) Str::uuid(),
        'order_id' => $order->id,
        'reference' => 'DOMNEX-SBX-'.Str::uuid(),
        'gateway' => 'safepay',
        'environment' => CommerceEnvironment::Sandbox,
        'provider_reference' => 'track_'.Str::uuid(),
        'status' => PaymentStatus::Pending,
        'currency' => 'PKR',
        'amount_minor' => 397290,
    ]);

    return $order;
}

function reconciliationResult(Payment $payment, string $capture = 'capture_example'): array
{
    return [
        'gateway' => 'safepay',
        'reference' => $payment->reference,
        'provider_reference' => $payment->provider_reference,
        'environment' => 'sandbox',
        'provider_status' => 'TRACKER_ENDED',
        'status' => 'paid',
        'amount_minor' => $payment->amount_minor,
        'currency' => $payment->currency,
        'payment_method' => 'card',
        'details_verified' => true,
        'payment_verified' => true,
        'financial_details' => [
            'charge_reference' => 'charge_example',
            'capture_reference' => $capture,
            'captured_amount_minor' => $payment->amount_minor,
            'balance_amount_minor' => $payment->amount_minor,
            'currency' => $payment->currency,
            'fee_amount_minor' => 634,
            'tax_amount_minor' => 44,
            'net_amount_minor' => 396656,
        ],
    ];
}

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    config([
        'commerce.environment' => 'sandbox',
        'services.safepay.environment' => 'sandbox',
        'payments.gateways.safepay.enabled' => true,
    ]);
    Http::preventStrayRequests();
});

it('verifies an existing full capture once and never fulfills sandbox items', function (): void {
    $user = reconciliationCustomer();
    $order = reconciliationOrder($user);
    $payment = $order->payments()->sole();
    $this->mock(SafepayGateway::class)->shouldReceive('verifyPayment')->once()
        ->with([
            'reference' => $payment->reference,
            'provider_reference' => $payment->provider_reference,
            'amount_minor' => 397290,
            'currency' => 'PKR',
        ])->andReturn(reconciliationResult($payment));

    $url = route('customer.orders.verify-payment', $order->uuid);
    $this->actingAs($user)->post($url, ['amount_minor' => 1, 'status' => 'paid'])
        ->assertRedirect(route('customer.orders.show', $order->uuid));

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($payment->fresh()->captured_amount_minor)->toBe(397290)
        ->and($payment->fresh()->provider_transaction_id)->toBe('capture_example')
        ->and($payment->fresh()->verified_at)->not->toBeNull()
        ->and($order->fresh()->paid_at)->not->toBeNull()
        ->and($order->items()->sole()->fulfillment_status)->toBe(FulfillmentStatus::Pending)
        ->and($order->payments()->count())->toBe(1);

    $this->post($url)->assertRedirect(route('customer.orders.show', $order->uuid));
    expect(ActivityLog::where('event', 'payment.verified')->count())->toBe(1)
        ->and(ActivityLog::where('event', 'order.paid')->count())->toBe(1);
});

it('does not credit a pending provider payment', function (): void {
    $order = reconciliationOrder(reconciliationCustomer());
    $payment = $order->payments()->sole();
    $result = reconciliationResult($payment);
    $result['status'] = 'pending';
    $result['provider_status'] = 'TRACKER_STARTED';
    $result['payment_verified'] = false;
    $result['financial_details'] = null;

    $this->mock(SafepayGateway::class)->shouldReceive('verifyPayment')->once()->andReturn($result);
    expect(app(PaymentReconciliationService::class)->reconcile($order->id))->toBe('unconfirmed')
        ->and($order->fresh()->status)->toBe(OrderStatus::PaymentProcessing)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and($payment->fresh()->verified_at)->toBeNull()
        ->and($payment->fresh()->provider_status)->toBe('TRACKER_STARTED');
});

it('rejects mismatched or incomplete provider evidence', function (string $field, mixed $value): void {
    $order = reconciliationOrder(reconciliationCustomer());
    $payment = $order->payments()->sole();
    $result = reconciliationResult($payment);
    data_set($result, $field, $value);
    $this->mock(SafepayGateway::class)->shouldReceive('verifyPayment')->once()->andReturn($result);

    expect(app(PaymentReconciliationService::class)->reconcile($order->id))->toBe('verification_failed')
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and($order->fresh()->status)->toBe(OrderStatus::PaymentProcessing)
        ->and(ActivityLog::where('event', 'order.paid')->count())->toBe(0);
})->with([
    'wrong reference' => ['reference', 'unrelated_payment'],
    'wrong tracker' => ['provider_reference', 'track_wrong'],
    'wrong amount' => ['amount_minor', 1],
    'wrong currency' => ['currency', 'USD'],
    'wrong environment' => ['environment', 'production'],
    'unverified payment' => ['payment_verified', false],
    'partial capture' => ['financial_details.captured_amount_minor', 1],
    'missing capture ID' => ['financial_details.capture_reference', null],
]);

it('leaves local records unchanged when the provider cannot be reached', function (): void {
    $order = reconciliationOrder(reconciliationCustomer());
    $payment = $order->payments()->sole();

    $this->mock(SafepayGateway::class)->shouldReceive('verifyPayment')->once()
        ->andThrow(new RuntimeException('Simulated gateway failure'));

    expect(app(PaymentReconciliationService::class)->reconcile($order->id))->toBe('verification_failed')
        ->and($order->fresh()->status)->toBe(OrderStatus::PaymentProcessing)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Pending);
});

it('rolls back the paid transition if an audit write fails', function (): void {
    $order = reconciliationOrder(reconciliationCustomer());
    $payment = $order->payments()->sole();
    $this->mock(SafepayGateway::class)->shouldReceive('verifyPayment')->once()->andReturn(reconciliationResult($payment));
    $this->mock(AuditLogger::class)->shouldReceive('log')->once()
        ->andThrow(new RuntimeException('Simulated audit failure'));

    expect(app(PaymentReconciliationService::class)->reconcile($order->id))->toBe('verification_failed')
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and($payment->fresh()->provider_transaction_id)->toBeNull()
        ->and($payment->fresh()->paid_at)->toBeNull()
        ->and($order->fresh()->status)->toBe(OrderStatus::PaymentProcessing)
        ->and($order->fresh()->paid_at)->toBeNull();
});

it('cannot credit one capture to two orders', function (): void {
    $first = reconciliationOrder(reconciliationCustomer());
    $second = reconciliationOrder(reconciliationCustomer());
    $firstPayment = $first->payments()->sole();
    $secondPayment = $second->payments()->sole();
    $this->mock(SafepayGateway::class)->shouldReceive('verifyPayment')->twice()->andReturn(
        reconciliationResult($firstPayment, 'capture_shared'),
        reconciliationResult($secondPayment, 'capture_shared')
    );

    $service = app(PaymentReconciliationService::class);
    expect($service->reconcile($first->id))->toBe('verified')
        ->and($service->reconcile($second->id))->toBe('verification_failed')
        ->and($second->fresh()->status)->toBe(OrderStatus::PaymentProcessing)
        ->and($secondPayment->fresh()->status)->toBe(PaymentStatus::Pending);
});

it('rejects guests other customers and staff from the customer verification route', function (): void {
    $order = reconciliationOrder(reconciliationCustomer());
    $url = route('customer.orders.verify-payment', $order->uuid);

    $this->mock(SafepayGateway::class)->shouldNotReceive('verifyPayment');
    $this->post($url)->assertRedirect(route('login'));
    $this->actingAs(reconciliationCustomer())->post($url)->assertNotFound();
    $this->actingAs(reconciliationCustomer('admin'))->post($url)->assertForbidden();
    $this->actingAs(reconciliationCustomer('support-staff'))->post($url)->assertForbidden();
});

it('does not query the provider when the sandbox gate is disabled', function (): void {
    $order = reconciliationOrder(reconciliationCustomer());
    config(['services.safepay.environment' => 'production']);
    $this->mock(SafepayGateway::class)->shouldNotReceive('verifyPayment');
    expect(app(PaymentReconciliationService::class)->reconcile($order->id))->toBe('ineligible');
});

it('preserves an unresolved attempt without a tracker for manual investigation', function (): void {
    $order = reconciliationOrder(reconciliationCustomer());
    $payment = $order->payments()->sole();
    $payment->forceFill(['status' => PaymentStatus::Unknown, 'provider_reference' => null])->save();
    $this->mock(SafepayGateway::class)->shouldNotReceive('verifyPayment');

    expect(app(PaymentReconciliationService::class)->reconcile($order->id))->toBe('no_reference')
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Unknown);
});

it('reconciles a specified sandbox order from the internal console', function (): void {
    $order = reconciliationOrder(reconciliationCustomer());
    $payment = $order->payments()->sole();
    $this->mock(SafepayGateway::class)->shouldReceive('verifyPayment')->once()->andReturn(reconciliationResult($payment));
    $this->artisan('domnex:reconcile-payment', ['order' => $order->uuid])
        ->expectsOutput('Reconciliation result: verified')->assertExitCode(0);
    expect($order->fresh()->status)->toBe(OrderStatus::Paid);
});
