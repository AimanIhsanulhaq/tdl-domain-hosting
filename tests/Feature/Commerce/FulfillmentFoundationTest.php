<?php

use App\Enums\CommerceEnvironment;
use App\Enums\CommerceItemType;
use App\Enums\DomainRegistrationStatus;
use App\Enums\HostingAccountStatus;
use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Models\DomainContact;
use App\Models\DomainRegistration;
use App\Models\HostingAccount;
use App\Models\HostingPackage;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function fulfillmentTestOrder(User $user): Order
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
        'total_minor' => 10000,
        'billing_details' => [
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
        ],
    ]);
}

function fulfillmentTestDomainItem(Order $order): OrderItem
{
    return OrderItem::forceCreate([
        'order_id' => $order->id,
        'item_type' => CommerceItemType::DomainRegistration,
        'item_key' => 'domain:example.com',
        'domain_name' => 'example.com',
        'description' => 'Domain registration',
        'period_months' => 12,
        'currency' => 'PKR',
        'unit_price_minor' => 10000,
        'total_minor' => 10000,
        'provider' => 'dynadot',
    ]);
}

function fulfillmentTestContact(User $user): DomainContact
{
    return DomainContact::forceCreate([
        'uuid' => (string) Str::uuid(),
        'user_id' => $user->id,
        'label' => 'Primary Contact',
        'contact_details' => [
            'email' => 'private-contact@example.com',
            'country_code' => 'PK',
        ],
        'is_default' => true,
    ]);
}

function fulfillmentTestRegistrationData(
    OrderItem $item,
    DomainContact $contact
): array {
    return [
        'uuid' => (string) Str::uuid(),
        'order_item_id' => $item->id,
        'domain_contact_id' => $contact->id,
        'domain_name' => 'example.com',
        'environment' => CommerceEnvironment::Sandbox,
        'registrar' => 'dynadot',
        'status' => DomainRegistrationStatus::Pending,
        'provisioning_key' => (string) Str::uuid(),
        'registration_years' => 1,
        'contact_snapshot' => $contact->contact_details,
        'nameservers' => [
            'ns1.example.com',
            'ns2.example.com',
        ],
    ];
}

function fulfillmentTestInvoiceData(Order $order): array
{
    return [
        'uuid' => (string) Str::uuid(),
        'order_id' => $order->id,
        'invoice_number' => 'INV-'.Str::uuid(),
        'environment' => CommerceEnvironment::Sandbox,
        'status' => InvoiceStatus::Draft,
        'currency' => 'PKR',
        'subtotal_minor' => 10000,
        'total_minor' => 10000,
        'billing_details' => $order->billing_details,
        'seller_details' => [
            'name' => 'Domnex',
        ],
        'line_items' => [
            [
                'description' => 'Domain registration',
                'amount_minor' => 10000,
            ],
        ],
    ];
}

test('customer can maintain encrypted domain contacts', function () {
    $user = User::factory()->create();

    $contact = fulfillmentTestContact($user);

    $raw = DB::table('domain_contacts')
        ->where('id', $contact->id)
        ->value('contact_details');

    expect($user->domainContacts()->count())->toBe(1)
        ->and($contact->user->id)->toBe($user->id)
        ->and($raw)->not->toContain('private-contact@example.com')
        ->and($contact->fresh()->contact_details['email'])
        ->toBe('private-contact@example.com')
        ->and($contact->toArray())
        ->not->toHaveKey('contact_details');
});

test('domain registration belongs to its order item', function () {
    $user = User::factory()->create();

    $item = fulfillmentTestDomainItem(
        fulfillmentTestOrder($user)
    );

    $contact = fulfillmentTestContact($user);

    $domain = DomainRegistration::forceCreate(
        fulfillmentTestRegistrationData($item, $contact)
    );

    expect($item->domainRegistration->id)->toBe($domain->id)
        ->and($domain->orderItem->id)->toBe($item->id)
        ->and($domain->domainContact->id)->toBe($contact->id)
        ->and($domain->fresh()->status)
        ->toBe(DomainRegistrationStatus::Pending)
        ->and($domain->fresh()->environment)
        ->toBe(CommerceEnvironment::Sandbox);
});

test('duplicate registrations for one order item are rejected', function () {
    $user = User::factory()->create();

    $item = fulfillmentTestDomainItem(
        fulfillmentTestOrder($user)
    );

    $contact = fulfillmentTestContact($user);

    DomainRegistration::forceCreate(
        fulfillmentTestRegistrationData($item, $contact)
    );

    expect(fn () => DomainRegistration::forceCreate(
        fulfillmentTestRegistrationData($item, $contact)
    ))->toThrow(QueryException::class);
});

test('registration snapshots remain unchanged when contacts are edited', function () {
    $user = User::factory()->create();

    $item = fulfillmentTestDomainItem(
        fulfillmentTestOrder($user)
    );

    $contact = fulfillmentTestContact($user);

    $domain = DomainRegistration::forceCreate(
        fulfillmentTestRegistrationData($item, $contact)
    );

    $contact->contact_details = [
        'email' => 'updated@example.com',
        'country_code' => 'PK',
    ];

    $contact->save();

    expect($domain->fresh()->contact_snapshot['email'])
        ->toBe('private-contact@example.com');
});

test('deleting a contact preserves registration history', function () {
    $user = User::factory()->create();

    $item = fulfillmentTestDomainItem(
        fulfillmentTestOrder($user)
    );

    $contact = fulfillmentTestContact($user);

    $domain = DomainRegistration::forceCreate(
        fulfillmentTestRegistrationData($item, $contact)
    );

    $contact->delete();

    expect($domain->fresh()->domain_contact_id)->toBeNull()
        ->and($domain->fresh()->contact_snapshot['email'])
        ->toBe('private-contact@example.com');
});

test('domain registration snapshots are encrypted and hidden', function () {
    $user = User::factory()->create();

    $item = fulfillmentTestDomainItem(
        fulfillmentTestOrder($user)
    );

    $domain = DomainRegistration::forceCreate(
        fulfillmentTestRegistrationData(
            $item,
            fulfillmentTestContact($user)
        )
    );

    $raw = DB::table('domain_registrations')
        ->where('id', $domain->id)
        ->value('contact_snapshot');

    expect($raw)->not->toContain('private-contact@example.com')
        ->and($domain->toArray())
        ->not->toHaveKey('contact_snapshot');
});

test('hosting accounts support manual provisioning', function () {
    $order = fulfillmentTestOrder(
        User::factory()->create()
    );

    $package = HostingPackage::forceCreate([
        'name' => 'Starter Hosting',
        'slug' => 'starter-hosting',
        'provider' => 'manual',
        'currency' => 'PKR',
        'price_minor' => 10000,
        'billing_period_months' => 12,
        'is_active' => true,
    ]);

    $item = OrderItem::forceCreate([
        'order_id' => $order->id,
        'item_type' => CommerceItemType::Hosting,
        'item_key' => 'hosting:'.$package->id.':example.com',
        'hosting_package_id' => $package->id,
        'domain_name' => 'example.com',
        'description' => 'Starter Hosting',
        'period_months' => 12,
        'currency' => 'PKR',
        'unit_price_minor' => 10000,
        'total_minor' => 10000,
        'provider' => 'manual',
    ]);

    $data = [
        'uuid' => (string) Str::uuid(),
        'order_item_id' => $item->id,
        'hosting_package_id' => $package->id,
        'environment' => CommerceEnvironment::Sandbox,
        'provider' => 'manual',
        'domain_name' => 'example.com',
        'status' => HostingAccountStatus::Pending,
        'provisioning_key' => (string) Str::uuid(),
        'billing_period_months' => 12,
    ];

    $account = HostingAccount::forceCreate($data);

    expect($item->hostingAccount->id)->toBe($account->id)
        ->and($package->hostingAccounts()->count())->toBe(1)
        ->and($account->fresh()->status)
        ->toBe(HostingAccountStatus::Pending);

    expect(fn () => HostingAccount::forceCreate([
        ...$data,
        'uuid' => (string) Str::uuid(),
        'provisioning_key' => (string) Str::uuid(),
    ]))->toThrow(QueryException::class);
});

test('orders can have an invoice with financial snapshots', function () {
    $order = fulfillmentTestOrder(
        User::factory()->create()
    );

    $invoice = Invoice::forceCreate(
        fulfillmentTestInvoiceData($order)
    );

    expect($order->invoice->id)->toBe($invoice->id)
        ->and($invoice->order->id)->toBe($order->id)
        ->and($invoice->fresh()->status)->toBe(InvoiceStatus::Draft)
        ->and($invoice->fresh()->total_minor)->toBe(10000)
        ->and($invoice->fresh()->line_items[0]['amount_minor'])
        ->toBe(10000);
});

test('duplicate invoices for the same order are rejected', function () {
    $order = fulfillmentTestOrder(
        User::factory()->create()
    );

    Invoice::forceCreate(
        fulfillmentTestInvoiceData($order)
    );

    expect(fn () => Invoice::forceCreate(
        fulfillmentTestInvoiceData($order)
    ))->toThrow(QueryException::class);
});

test('invoice billing information is encrypted and hidden', function () {
    $order = fulfillmentTestOrder(
        User::factory()->create()
    );

    $invoice = Invoice::forceCreate(
        fulfillmentTestInvoiceData($order)
    );

    $raw = DB::table('invoices')
        ->where('id', $invoice->id)
        ->value('billing_details');

    expect($raw)->not->toContain('customer@example.com')
        ->and($invoice->fresh()->billing_details['email'])
        ->toBe('customer@example.com')
        ->and($invoice->toArray())
        ->not->toHaveKey('billing_details');
});
