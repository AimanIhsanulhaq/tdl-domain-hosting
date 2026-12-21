<?php

use App\Enums\CommerceEnvironment;
use App\Enums\CommerceItemType;
use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Jobs\ProcessSafepayWebhookEvent;
use App\Jobs\ReconcilePendingSandboxPayment;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\User;
use App\Services\Payments\PaymentAutomationService;
use App\Services\Payments\SafepayGateway;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

function automationCustomer(string $role = 'customer'): User
{
    $user = User::factory()->create(['account_status' => 'active']);
    $user->assignRole($role);
    return $user;
}

function automationOrder(User $user): Order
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

function automationVerifiedResult(Payment $payment, string $capture = 'capture_example'): array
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

function automationPayload(Payment $payment, array $changes = []): array
{
    return array_replace_recursive([
        'token' => 'evt_'.Str::uuid(),
        'version' => '2.0.0',
        'merchant_api_key' => 'test-merchant-key',
        'type' => 'payment.succeeded',
        'data' => [
            'tracker' => $payment->provider_reference,
            'state' => 'TRACKER_ENDED',
            'amount' => $payment->amount_minor,
            'currency' => 'PKR',
            'metadata' => ['order_id' => $payment->reference],
        ],
    ], $changes);
}

function automationInbox(array $payload): PaymentWebhookEvent
{
    $raw = json_encode($payload, JSON_THROW_ON_ERROR);

    // Model an event already accepted by the signed inbox. The separate
    // SafepayWebhookTest suite tests the actual HTTP authentication boundary.
    return PaymentWebhookEvent::forceCreate([
        'gateway' => 'safepay',
        'environment' => 'sandbox',
        'event_hash' => hash('sha256', $raw),
        'event_type' => $payload['type'] ?? null,
        'provider_reference' => data_get($payload, 'data.tracker'),
        'payload' => $raw,
        'status' => 'pending',
        'attempts' => 0,
        'received_at' => now(),
    ]);
}

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    config([
        'payment_automation.enabled' => true,
        'commerce.environment' => 'sandbox',
        'services.safepay.environment' => 'sandbox',
        'services.safepay.api_key' => 'test-merchant-key',
        'services.safepay.webhook_secret' => 'test-webhook-signing-secret',
        'payments.gateways.safepay.enabled' => true,
        'queue.default' => 'database',
        'queue.connections.database.retry_after' => 90,
    ]);
    Http::preventStrayRequests();
});

it('verifies a stored webhook once and does not provision the paid order', function (): void {
    $order = automationOrder(automationCustomer());
    $payment = $order->payments()->sole();
    $event = automationInbox(automationPayload($payment, [
        // The webhook is only a trigger. Even an incorrect event amount
        // cannot become the amount credited to the customer.
        'data' => ['amount' => 1],
    ]));
    $this->mock(SafepayGateway::class)->shouldReceive('verifyPayment')->once()
        ->with([
            'reference' => $payment->reference,
            'provider_reference' => $payment->provider_reference,
            'amount_minor' => 397290,
            'currency' => 'PKR',
        ])->andReturn(automationVerifiedResult($payment));

    $service = app(PaymentAutomationService::class);
    (new ProcessSafepayWebhookEvent($event->id))->handle($service);
    (new ProcessSafepayWebhookEvent($event->id))->handle($service);

    expect($event->fresh()->status)->toBe('processed')
        ->and($event->fresh()->attempts)->toBe(1)
        ->and($event->fresh()->processed_at)->not->toBeNull()
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($payment->fresh()->captured_amount_minor)->toBe(397290)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($order->items()->sole()->fulfillment_status)->toBe(FulfillmentStatus::Pending)
        ->and(ActivityLog::where('event', 'payment.verified')->count())->toBe(1)
        ->and(ActivityLog::where('event', 'order.paid')->count())->toBe(1);
});

it('processes a signed HTTP delivery through the existing inbox', function (): void {
    $order = automationOrder(automationCustomer());
    $payment = $order->payments()->sole();
    $payload = automationPayload($payment);
    $raw = json_encode($payload, JSON_THROW_ON_ERROR);
    $signature = hash_hmac('sha512', $raw, 'test-webhook-signing-secret');

    $this->call('POST', route('webhooks.payments.safepay'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_SFPY_SIGNATURE' => $signature,
    ], $raw)->assertSuccessful();

    $event = PaymentWebhookEvent::query()->sole();
    expect($event->status)->toBe('pending')
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Pending);

    $this->mock(SafepayGateway::class)->shouldReceive('verifyPayment')->once()
        ->andReturn(automationVerifiedResult($payment));
    app(PaymentAutomationService::class)->processWebhook($event->id);

    expect($event->fresh()->status)->toBe('processed')
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid);
});

it('handles a second delivery after successful reconciliation without another provider call', function (): void {
    $order = automationOrder(automationCustomer());
    $payment = $order->payments()->sole();
    $first = automationInbox(automationPayload($payment));
    $second = automationInbox(automationPayload($payment));
    $this->mock(SafepayGateway::class)->shouldReceive('verifyPayment')->once()
        ->andReturn(automationVerifiedResult($payment));
    $service = app(PaymentAutomationService::class);
    $service->processWebhook($first->id);
    $service->processWebhook($second->id);

    expect($first->fresh()->status)->toBe('processed')
        ->and($second->fresh()->status)->toBe('processed')
        ->and(ActivityLog::where('event', 'order.paid')->count())->toBe(1);
});

it('rejects unexpected webhook identities and versions', function (array $changes, string $reason): void {
    $order = automationOrder(automationCustomer());
    $payment = $order->payments()->sole();
    $event = automationInbox(automationPayload($payment, $changes));
    $this->mock(SafepayGateway::class)->shouldNotReceive('verifyPayment');
    app(PaymentAutomationService::class)->processWebhook($event->id);

    expect($event->fresh()->status)->toBe('needs_review')
        ->and($event->fresh()->last_error)->toBe($reason)
        ->and($order->fresh()->status)->toBe(OrderStatus::PaymentProcessing);
})->with([
    'merchant' => [['merchant_api_key' => 'another-merchant'], 'merchant_mismatch'],
    'tracker' => [['data' => ['tracker' => 'invalid']], 'invalid_tracker'],
    'reference' => [['data' => ['metadata' => ['order_id' => 'wrong-reference']]], 'reference_mismatch'],
    'version' => [['version' => '9.0.0'], 'unsupported_event_version'],
]);

it('ignores authorization and flags refunds without recording payment', function (string $type, string $status): void {
    $order = automationOrder(automationCustomer());
    $payment = $order->payments()->sole();
    $event = automationInbox(automationPayload($payment, ['type' => $type]));
    $this->mock(SafepayGateway::class)->shouldNotReceive('verifyPayment');
    app(PaymentAutomationService::class)->processWebhook($event->id);

    expect($event->fresh()->status)->toBe($status)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Pending);
})->with([
    ['authorization.succeeded', 'ignored'],
    ['payment.refunded', 'needs_review'],
]);

it('retries a webhook that arrives before its tracker is stored', function (): void {
    $order = automationOrder(automationCustomer());
    $payment = $order->payments()->sole();
    $event = automationInbox(automationPayload($payment));
    $tracker = $payment->provider_reference;
    $payment->forceFill(['provider_reference' => null])->save();
    $service = app(PaymentAutomationService::class);
    $this->mock(SafepayGateway::class)->shouldReceive('verifyPayment')->once()
        ->andReturn(automationVerifiedResult($payment->forceFill(['provider_reference' => $tracker])));

    $service->processWebhook($event->id);
    expect($event->fresh()->status)->toBe('retrying')
        ->and($event->fresh()->last_error)->toBe('payment_not_found')
        ->and($event->fresh()->attempts)->toBe(1);

    // An immediate duplicate work item must not bypass backoff.
    $payment->save();
    $service->processWebhook($event->id);
    expect($event->fresh()->attempts)->toBe(1);

    $this->travel(61)->seconds();
    $service->processWebhook($event->id);
    expect($event->fresh()->status)->toBe('processed')
        ->and($event->fresh()->attempts)->toBe(2)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Paid);
});

it('automatically reconciles an older payment even without a webhook', function (): void {
    $order = automationOrder(automationCustomer());
    $payment = $order->payments()->sole();
    $this->travel(2)->minutes();
    $this->mock(SafepayGateway::class)->shouldReceive('verifyPayment')->once()
        ->andReturn(automationVerifiedResult($payment));
    $service = app(PaymentAutomationService::class);
    (new ReconcilePendingSandboxPayment($payment->id))->handle($service);
    (new ReconcilePendingSandboxPayment($payment->id))->handle($service);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($payment->fresh()->reconciliation_result)->toBe('verified')
        ->and((int) $payment->fresh()->reconciliation_attempts)->toBe(1)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($order->items()->sole()->fulfillment_status)->toBe(FulfillmentStatus::Pending);
});

it('keeps an unconfirmed payment pending and respects the retry time', function (): void {
    $order = automationOrder(automationCustomer());
    $payment = $order->payments()->sole();
    $this->travel(2)->minutes();
    $result = automationVerifiedResult($payment);
    $result['status'] = 'pending';
    $result['provider_status'] = 'TRACKER_STARTED';
    $result['payment_verified'] = false;
    $result['financial_details'] = null;

    $this->mock(SafepayGateway::class)->shouldReceive('verifyPayment')->twice()->andReturn(
        $result,
        automationVerifiedResult($payment)
    );

    $service = app(PaymentAutomationService::class);
    $service->reconcilePendingPayment($payment->id);
    $service->reconcilePendingPayment($payment->id);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and($payment->fresh()->reconciliation_result)->toBe('unconfirmed')
        ->and((int) $payment->fresh()->reconciliation_attempts)->toBe(1)
        ->and($order->fresh()->status)->toBe(OrderStatus::PaymentProcessing);

    $this->travel(61)->seconds();
    $service->reconcilePendingPayment($payment->id);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and((int) $payment->fresh()->reconciliation_attempts)->toBe(2);
});

it('does not credit mismatched provider evidence during scheduled checks', function (): void {
    $order = automationOrder(automationCustomer());
    $payment = $order->payments()->sole();
    $this->travel(2)->minutes();

    $result = automationVerifiedResult($payment);
    $result['amount_minor'] = 1;
    $this->mock(SafepayGateway::class)->shouldReceive('verifyPayment')->once()->andReturn($result);

    app(PaymentAutomationService::class)->reconcilePendingPayment($payment->id);
    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and($payment->fresh()->reconciliation_result)->toBe('verification_failed')
        ->and($order->fresh()->status)->toBe(OrderStatus::PaymentProcessing)
        ->and(ActivityLog::where('event', 'order.paid')->count())->toBe(0);
});

it('recovers an expired webhook processing lease', function (): void {
    $order = automationOrder(automationCustomer());
    $payment = $order->payments()->sole();
    $event = automationInbox(automationPayload($payment));
    $event->forceFill([
        'status' => 'processing',
        'attempts' => 1,
        'next_attempt_at' => now()->addMinute(),
    ])->save();
    $this->mock(SafepayGateway::class)->shouldReceive('verifyPayment')->once()
        ->andReturn(automationVerifiedResult($payment));

    $service = app(PaymentAutomationService::class);
    $service->processWebhook($event->id);
    expect($event->fresh()->attempts)->toBe(1)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Pending);
    $this->travel(61)->seconds();
    $service->processWebhook($event->id);
    expect($event->fresh()->attempts)->toBe(2)
        ->and($event->fresh()->status)->toBe('processed');
});

it('stops exhausted work for review without altering either financial record', function (): void {
    $order = automationOrder(automationCustomer());
    $payment = $order->payments()->sole();
    $event = automationInbox(automationPayload($payment));
    $event->forceFill(['attempts' => 8])->save();
    $payment->forceFill(['reconciliation_attempts' => 8])->save();
    $this->travel(2)->minutes();

    $this->mock(SafepayGateway::class)->shouldNotReceive('verifyPayment');
    $service = app(PaymentAutomationService::class);
    $service->processWebhook($event->id);
    $service->reconcilePendingPayment($payment->id);

    expect($event->fresh()->status)->toBe('needs_review')
        ->and($payment->fresh()->reconciliation_result)->toBe('needs_review')
        ->and($service->dueWebhooks()->count())->toBe(0)
        ->and($service->duePayments()->count())->toBe(0)
        ->and($order->fresh()->status)->toBe(OrderStatus::PaymentProcessing)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Pending);
});

it('dispatches only eligible work on the dedicated payments queue', function (): void {
    Queue::fake();
    $eligible = automationOrder(automationCustomer())->payments()->sole();
    $event = automationInbox(automationPayload($eligible));
    $missing = automationOrder(automationCustomer())->payments()->sole();
    $missing->forceFill(['provider_reference' => null])->save();
    $this->travel(2)->minutes();
    $recent = automationOrder(automationCustomer())->payments()->sole();

    $this->artisan('domnex:dispatch-payment-reconciliation')->assertSuccessful();
    Queue::assertPushedOn('payments', ProcessSafepayWebhookEvent::class, fn ($job) => $job->eventId === $event->id);
    Queue::assertPushedOn('payments', ReconcilePendingSandboxPayment::class, fn ($job) => $job->paymentId === $eligible->id);
    Queue::assertPushed(ReconcilePendingSandboxPayment::class, 1);
    Queue::assertNotPushed(ReconcilePendingSandboxPayment::class, fn ($job) => in_array($job->paymentId, [$missing->id, $recent->id], true));
});

it('does not process or dispatch when sandbox automation is disabled', function (string $key, mixed $value): void {
    Queue::fake();
    $order = automationOrder(automationCustomer());
    $payment = $order->payments()->sole();
    $event = automationInbox(automationPayload($payment));
    $this->travel(2)->minutes();
    config([$key => $value]);

    $this->mock(SafepayGateway::class)->shouldNotReceive('verifyPayment');
    $this->artisan('domnex:dispatch-payment-reconciliation')->assertSuccessful();
    Queue::assertNothingPushed();

    $service = app(PaymentAutomationService::class);
    $service->processWebhook($event->id);
    $service->reconcilePendingPayment($payment->id);
    expect($event->fresh()->status)->toBe('pending')
        ->and($event->fresh()->attempts)->toBe(0)
        ->and((int) $payment->fresh()->reconciliation_attempts)->toBe(0);
})->with([
    ['payment_automation.enabled', false],
    ['services.safepay.environment', 'production'],
    ['commerce.environment', 'production'],
    ['payments.gateways.safepay.enabled', false],
]);

it('refuses a synchronous queue or unsafe retry timeout', function (string $key, mixed $value): void {
    Queue::fake();
    config([$key => $value]);
    $this->artisan('domnex:dispatch-payment-reconciliation')->assertFailed();
    Queue::assertNothingPushed();
})->with([
    ['queue.default', 'sync'],
    ['queue.connections.database.retry_after', 60],
]);
