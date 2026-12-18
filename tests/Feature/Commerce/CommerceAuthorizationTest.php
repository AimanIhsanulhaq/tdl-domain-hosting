<?php

use App\Enums\CommerceEnvironment;
use App\Enums\CommerceItemType;
use App\Enums\DomainRegistrationStatus;
use App\Enums\HostingAccountStatus;
use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DomainContact;
use App\Models\DomainRegistration;
use App\Models\HostingAccount;
use App\Models\HostingPackage;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->owner->assignRole('customer');

    $this->otherCustomer = User::factory()->create();
    $this->otherCustomer->assignRole('customer');

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->support = User::factory()->create();
    $this->support->assignRole('support-staff');

    $this->superAdmin = User::factory()->create();
    $this->superAdmin->assignRole('super-admin');

    $this->order = Order::forceCreate([
        'uuid' => (string) Str::uuid(),
        'order_number' => 'DOM-'.Str::uuid(),
        'checkout_key' => (string) Str::uuid(),
        'user_id' => $this->owner->id,
        'environment' => CommerceEnvironment::Sandbox,
        'status' => OrderStatus::Pending,
        'currency' => 'PKR',
        'subtotal_minor' => 10000,
        'total_minor' => 10000,
        'billing_details' => [
            'name' => 'Test Customer',
        ],
    ]);

    $this->payment = Payment::forceCreate([
        'uuid' => (string) Str::uuid(),
        'order_id' => $this->order->id,
        'reference' => 'PAY-'.Str::uuid(),
        'gateway' => 'safepay',
        'environment' => CommerceEnvironment::Sandbox,
        'status' => PaymentStatus::Pending,
        'currency' => 'PKR',
        'amount_minor' => 10000,
    ]);

    $this->contact = DomainContact::forceCreate([
        'uuid' => (string) Str::uuid(),
        'user_id' => $this->owner->id,
        'label' => 'Primary Contact',
        'contact_details' => [
            'email' => 'owner@example.com',
        ],
    ]);

    $domainItem = OrderItem::forceCreate([
        'order_id' => $this->order->id,
        'item_type' => CommerceItemType::DomainRegistration,
        'item_key' => 'domain:example.com',
        'domain_name' => 'example.com',
        'description' => 'Domain registration',
        'period_months' => 12,
        'currency' => 'PKR',
        'unit_price_minor' => 5000,
        'total_minor' => 5000,
        'provider' => 'dynadot',
    ]);

    $this->domain = DomainRegistration::forceCreate([
        'uuid' => (string) Str::uuid(),
        'order_item_id' => $domainItem->id,
        'domain_contact_id' => $this->contact->id,
        'domain_name' => 'example.com',
        'environment' => CommerceEnvironment::Sandbox,
        'registrar' => 'dynadot',
        'status' => DomainRegistrationStatus::Pending,
        'provisioning_key' => (string) Str::uuid(),
        'contact_snapshot' => $this->contact->contact_details,
    ]);

    $package = HostingPackage::forceCreate([
        'name' => 'Starter Hosting',
        'slug' => 'starter-hosting',
        'currency' => 'PKR',
        'price_minor' => 5000,
    ]);

    $hostingItem = OrderItem::forceCreate([
        'order_id' => $this->order->id,
        'item_type' => CommerceItemType::Hosting,
        'item_key' => 'hosting:'.$package->id.':example.com',
        'hosting_package_id' => $package->id,
        'domain_name' => 'example.com',
        'description' => 'Starter Hosting',
        'period_months' => 12,
        'currency' => 'PKR',
        'unit_price_minor' => 5000,
        'total_minor' => 5000,
        'provider' => 'manual',
    ]);

    $this->hosting = HostingAccount::forceCreate([
        'uuid' => (string) Str::uuid(),
        'order_item_id' => $hostingItem->id,
        'hosting_package_id' => $package->id,
        'environment' => CommerceEnvironment::Sandbox,
        'provider' => 'manual',
        'domain_name' => 'example.com',
        'status' => HostingAccountStatus::Pending,
        'provisioning_key' => (string) Str::uuid(),
        'billing_period_months' => 12,
    ]);

    $this->invoice = Invoice::forceCreate([
        'uuid' => (string) Str::uuid(),
        'order_id' => $this->order->id,
        'invoice_number' => 'INV-'.Str::uuid(),
        'environment' => CommerceEnvironment::Sandbox,
        'status' => InvoiceStatus::Draft,
        'currency' => 'PKR',
        'subtotal_minor' => 10000,
        'total_minor' => 10000,
        'billing_details' => $this->order->billing_details,
        'seller_details' => ['name' => 'Domnex'],
        'line_items' => [
            [
                'description' => 'Domain registration',
                'amount_minor' => 5000,
            ],
            [
                'description' => 'Starter Hosting',
                'amount_minor' => 5000,
            ],
        ],
    ]);
});

test('customers can view their own commerce records', function () {
    $gate = Gate::forUser($this->owner);

    expect($gate->allows('view', $this->order))->toBeTrue()
        ->and($gate->allows('view', $this->payment))->toBeTrue()
        ->and($gate->allows('view', $this->contact))->toBeTrue()
        ->and($gate->allows('view', $this->domain))->toBeTrue()
        ->and($gate->allows('view', $this->hosting))->toBeTrue()
        ->and($gate->allows('view', $this->invoice))->toBeTrue();
});

test('customers cannot view another customers commerce records', function () {
    $gate = Gate::forUser($this->otherCustomer);

    expect($gate->allows('view', $this->order))->toBeFalse()
        ->and($gate->allows('view', $this->payment))->toBeFalse()
        ->and($gate->allows('view', $this->contact))->toBeFalse()
        ->and($gate->allows('view', $this->domain))->toBeFalse()
        ->and($gate->allows('view', $this->hosting))->toBeFalse()
        ->and($gate->allows('view', $this->invoice))->toBeFalse();
});

test('customers cannot perform privileged commerce operations', function () {
    $gate = Gate::forUser($this->owner);

    expect($gate->allows('update', $this->order))->toBeFalse()
        ->and($gate->allows('reconcile', $this->payment))->toBeFalse()
        ->and($gate->allows('reconcile', $this->domain))->toBeFalse()
        ->and($gate->allows('update', $this->hosting))->toBeFalse();
});

test('customers can manage their own domain contacts', function () {
    $gate = Gate::forUser($this->owner);

    expect($gate->allows('create', DomainContact::class))->toBeTrue()
        ->and($gate->allows('update', $this->contact))->toBeTrue()
        ->and($gate->allows('delete', $this->contact))->toBeTrue();
});

test('customers cannot manage another customers domain contacts', function () {
    $gate = Gate::forUser($this->otherCustomer);

    expect($gate->allows('update', $this->contact))->toBeFalse()
        ->and($gate->allows('delete', $this->contact))->toBeFalse();
});

test('domain nameserver authorization enforces ownership', function () {
    expect(
        Gate::forUser($this->owner)
            ->allows('updateNameservers', $this->domain)
    )->toBeTrue()
        ->and(
            Gate::forUser($this->otherCustomer)
                ->allows('updateNameservers', $this->domain)
        )->toBeFalse();
});

test('invoice downloads enforce ownership', function () {
    expect(
        Gate::forUser($this->owner)
            ->allows('download', $this->invoice)
    )->toBeTrue()
        ->and(
            Gate::forUser($this->otherCustomer)
                ->allows('download', $this->invoice)
        )->toBeFalse();
});

test('administrators can access payment reconciliation', function () {
    $gate = Gate::forUser($this->admin);

    expect($gate->allows('view', $this->payment))->toBeTrue()
        ->and($gate->allows('reconcile', $this->payment))->toBeTrue();
});

test('support staff cannot access payment management', function () {
    $gate = Gate::forUser($this->support);

    expect($gate->allows('view', $this->payment))->toBeFalse()
        ->and($gate->allows('reconcile', $this->payment))->toBeFalse();
});

test('super administrators receive commerce payment permissions', function () {
    expect($this->superAdmin->can('payments.view'))->toBeTrue()
        ->and($this->superAdmin->can('payments.manage'))->toBeTrue();
});
