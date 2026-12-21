<?php

namespace App\Services\Commerce;

use App\Enums\CommerceEnvironment;
use App\Enums\CommerceItemType;
use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CheckoutService
{
    public function __construct(
        private readonly DomainPricingService $pricing,
        private readonly PaymentGatewayManager $gateways,
        private readonly AuditLogger $audit,
    ) {}

    public function review(User $user): array
    {
        $this->authorizeCustomer($user);
        $this->sandboxGateway();

        $cart = Cart::query()->where('user_id', $user->id)->first();
        $snapshot = $this->cartSnapshot($cart);
        $quotes = $this->freshQuotes($snapshot);

        return [
            'key' => (string) Str::uuid(),
            'user_id' => $user->id,
            'expires_at' => now()->addMinutes(5)->timestamp,
            'cart' => $snapshot,
            'quotes' => $quotes,
            'total_minor' => array_sum(array_column($quotes, 'unit_price_minor')),
        ];
    }

    /**
     * Persist order and payment before contacting a remote gateway.
     * Returns an existing order without starting another payment on replay.
     */
    public function place(User $user, array $review, array $billing): array
    {
        $this->authorizeCustomer($user);
        abort_unless(($review['user_id'] ?? null) === $user->id, 403);

        $gatewayName = $this->sandboxGateway();
        $gateway = $this->gateways->gateway($gatewayName);

        $existing = Order::query()
            ->where('user_id', $user->id)
            ->where('checkout_key', $review['key'])
            ->first();

        if ($existing) {
            return ['order' => $existing, 'checkout_url' => null];
        }

        if (now()->timestamp >= $review['expires_at']) {
            $this->invalid('Your quote has expired. Review your cart again.');
        }

        // Do not hold database locks while making provider requests.
        $quotes = $this->freshQuotes($review['cart']);

        if ($quotes !== $review['quotes']) {
            $this->invalid('Domain prices changed. Please review the updated quote.');
        }

        $created = DB::transaction(function () use ($user, $review, $quotes, $billing, $gatewayName): array {
            // Same lock order as CartService: user first, cart second.
            $owner = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->authorizeCustomer($owner);

            $existing = Order::query()
                ->where('user_id', $owner->id)
                ->where('checkout_key', $review['key'])
                ->first();

            if ($existing) {
                return ['order' => $existing, 'payment' => null];
            }

            $cart = Cart::query()->where('user_id', $owner->id)->lockForUpdate()->first();
            if ($this->cartSnapshot($cart, true) !== $review['cart']) {
                $this->invalid('Your cart has changed. Please review it again.');
            }

            if (now()->timestamp >= $review['expires_at']) {
                $this->invalid('Your quote has expired. Please review it again.');
            }

            // Temporary V1 safeguard: don't create another unpaid sandbox order
            // while payment reconciliation for an earlier order is outstanding.
            $openOrder = Order::query()
                ->where('user_id', $owner->id)
                ->where('environment', CommerceEnvironment::Sandbox->value)
                ->whereIn('status', [
                    OrderStatus::Pending->value,
                    OrderStatus::PaymentProcessing->value,
                ])
                ->first();

            if ($openOrder) {
                return ['order' => $openOrder, 'payment' => null];
            }

            $total = array_sum(array_column($quotes, 'unit_price_minor'));
            $uuid = (string) Str::uuid();

            $order = Order::forceCreate([
                'uuid' => $uuid,
                'order_number' => 'DOM-' . strtoupper($uuid),
                'checkout_key' => $review['key'],
                'user_id' => $owner->id,
                'environment' => CommerceEnvironment::Sandbox,
                'status' => OrderStatus::PaymentProcessing,
                'currency' => 'PKR',
                'subtotal_minor' => $total,
                'discount_minor' => 0,
                'tax_minor' => 0,
                'total_minor' => $total,
                // The existing encrypted cast protects this immutable snapshot.
                // Registrar-ready contacts will be created in the fulfillment stage.
                'billing_details' => [...$billing, 'registrant_same_as_billing' => true],
            ]);

            foreach ($review['cart'] as $item) {
                $quote = $quotes[$item['domain_name']];

                OrderItem::forceCreate([
                    'order_id' => $order->id,
                    'item_type' => CommerceItemType::DomainRegistration,
                    'item_key' => $item['item_key'],
                    'domain_name' => $item['domain_name'],
                    'description' => 'Domain registration',
                    'period_months' => 12,
                    'currency' => $quote['currency'],
                    'unit_price_minor' => $quote['unit_price_minor'],
                    'total_minor' => $quote['unit_price_minor'],
                    'renewal_price_minor' => $quote['renewal_price_minor'],
                    'provider' => $quote['provider'],
                    'provider_currency' => $quote['provider_currency'],
                    'provider_cost_minor' => $quote['provider_cost_minor'],
                    'exchange_rate' => $quote['exchange_rate'],
                    'fulfillment_status' => FulfillmentStatus::Pending,
                ]);
            }

            $paymentUuid = (string) Str::uuid();
            $payment = Payment::forceCreate([
                'uuid' => $paymentUuid,
                'order_id' => $order->id,
                'reference' => 'DOMNEX-SBX-' . $paymentUuid,
                'gateway' => $gatewayName,
                'environment' => CommerceEnvironment::Sandbox,
                // Claim the single initiation attempt before the transaction commits.
                'status' => PaymentStatus::Processing,
                'currency' => $order->currency,
                'amount_minor' => $total,
            ]);

            $this->audit->log('order.created', "Sandbox order created: {$order->order_number}", $order, [
                'currency' => $order->currency,
                'total_minor' => $total,
                'item_count' => count($quotes),
                'environment' => 'sandbox',
            ], $owner->id);

            $this->audit->log('payment.checkout_started', 'Sandbox payment initiation started.', $payment, [
                'order_id' => $order->id,
                'gateway' => $gatewayName,
                'amount_minor' => $total,
                'currency' => $payment->currency,
            ], $owner->id);

            // Only clear the cart after its contents are durably copied to the order.
            $cart->items()->delete();

            return ['order' => $order, 'payment' => $payment];
        });

        $order = $created['order'];
        $payment = $created['payment'];

        if (! $payment) {
            return ['order' => $order, 'checkout_url' => null];
        }

        $validatedProviderReference = null;

        try {
            $result = $gateway->createCheckout([
                'reference' => $payment->reference,
                'amount_minor' => $payment->amount_minor,
                'currency' => $payment->currency,
                'return_url' => route('customer.orders.show', $order->uuid),
                'cancel_url' => route('customer.orders.show', $order->uuid),
            ]);

            $providerReference = $result['provider_reference'] ?? null;
            $url = $result['checkout_url'] ?? null;

            // The adapter additionally verifies the provider-specific host.
            if (
                ($result['gateway'] ?? null) !== $payment->gateway
                || ($result['reference'] ?? null) !== $payment->reference
                || ($result['amount_minor'] ?? null) !== $payment->amount_minor
                || ($result['currency'] ?? null) !== $payment->currency
                || ($result['status'] ?? null) !== 'pending'
                || ! is_string($providerReference)
                || trim($providerReference) === ''
                || strlen($providerReference) > 150
                || ! is_string($url)
                || parse_url($url, PHP_URL_SCHEME) !== 'https'
                || ! filled(parse_url($url, PHP_URL_HOST))
            ) {
                throw new \RuntimeException('Invalid hosted checkout result.');
            }

            $validatedProviderReference = $providerReference;

            DB::transaction(function () use ($payment, $providerReference, $user): void {
                $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== PaymentStatus::Processing || $locked->provider_reference !== null) {
                    throw new \RuntimeException('Payment state changed during initiation.');
                }

                $locked->forceFill([
                    'provider_reference' => $providerReference,
                    'status' => PaymentStatus::Pending,
                ])->save();

                $this->audit->log('payment.checkout_created', 'Sandbox hosted checkout created.', $locked, [
                    'order_id' => $locked->order_id,
                    'gateway' => $locked->gateway,
                ], $user->id);
            });
        } catch (Throwable $exception) {
            // A timeout does not prove that a provider session was not created.
            // Never automatically repeat an uncertain financial operation.
            $this->recordUncertain($payment, $user->id, $exception, $validatedProviderReference);
            return ['order' => $order, 'checkout_url' => null];
        }

        return ['order' => $order, 'checkout_url' => $url];
    }

    private function recordUncertain(Payment $payment, int $actorId, Throwable $exception, ?string $providerReference): void
    {
        Log::warning('Sandbox checkout requires reconciliation.', [
            'payment_id' => $payment->id,
            'exception_class' => $exception::class,
        ]);

        try {
            DB::transaction(function () use ($payment, $actorId, $providerReference): void {
                $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
                if ($locked->status !== PaymentStatus::Processing) {
                    return;
                }

                $locked->forceFill([
                    'status' => PaymentStatus::Unknown,
                    'failure_code' => 'checkout_initiation_uncertain',
                    'provider_reference' => $locked->provider_reference ?? $providerReference,
                ])->save();

                $this->audit->log('payment.checkout_uncertain', 'Sandbox checkout requires reconciliation.', $locked, [
                    'order_id' => $locked->order_id,
                    'gateway' => $locked->gateway,
                ], $actorId);
            });
        } catch (Throwable $logException) {
            // The already-committed Processing state still blocks duplicate initiation.
            Log::error('Could not persist checkout reconciliation state.', [
                'payment_id' => $payment->id,
                'exception_class' => $logException::class,
            ]);
        }
    }

    private function authorizeCustomer(User $user): void
    {
        abort_unless(
            $user->hasRole('customer')
            && ! $user->hasAnyRole(['super-admin', 'admin', 'support-staff'])
            && $user->can('orders.view-own')
            && $user->account_status === 'active'
            && $user->hasVerifiedEmail(),
            403
        );
    }

    private function sandboxGateway(): string
    {
        // Explicit release gate. Adding another gateway later requires only an
        // adapter and updated environment policy, not a rewritten order workflow.
        abort_unless(
            config('commerce.environment') === 'sandbox'
            && config('services.safepay.environment') === 'sandbox',
            503,
            'Checkout is currently available only in sandbox.'
        );

        $name = $this->gateways->defaultGateway();

        abort_unless(
            $name === 'safepay'
            && in_array($name, $this->gateways->availableGateways('PKR'), true),
            503,
            'No supported sandbox payment gateway is enabled.'
        );

        return $name;
    }

    private function cartSnapshot(?Cart $cart, bool $lock = false): array
    {
        if (! $cart || $cart->currency !== 'PKR') {
            $this->invalid('Your cart is empty or its currency is unsupported.');
        }

        $query = $cart->items()->orderBy('id');
        if ($lock) {
            $query->lockForUpdate();
        }
        $items = $query->get();

        if ($items->isEmpty() || $items->count() > (int) config('commerce.cart.max_items', 20)) {
            $this->invalid('Your cart is empty or exceeds the item limit.');
        }

        $snapshot = [];
        $domains = [];

        foreach ($items as $item) {
            $domain = $item->domain_name;
            // Initial sandbox scope: common single-year TLDs only.
            if (
                $item->item_type !== CommerceItemType::DomainRegistration
                || $item->period_months !== 12
                || ! is_string($domain)
                || ! preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.(com|net|org)$/D', $domain)
                || in_array($domain, $domains, true)
            ) {
                $this->invalid('Sandbox checkout currently supports one-year .com, .net and .org registrations only.');
            }

            $domains[] = $domain;
            $snapshot[] = [
                'id' => $item->id,
                'item_key' => $item->item_key,
                'domain_name' => $domain,
                'unit_price_minor' => $item->unit_price_minor,
                'renewal_price_minor' => $item->renewal_price_minor,
            ];
        }

        return $snapshot;
    }

    private function freshQuotes(array $snapshot): array
    {
        try {
            $quotes = $this->pricing->quotes(array_column($snapshot, 'domain_name'));
        } catch (Throwable $exception) {
            Log::warning('Checkout price verification failed.', [
                'exception_class' => $exception::class,
            ]);
            $this->invalid('Could not confirm domain availability and pricing. Please try again.');
        }

        $normalized = [];

        foreach ($snapshot as $item) {
            $domain = $item['domain_name'];
            $quote = $quotes[$domain] ?? null;

            if (
                ! is_array($quote)
                || ($quote['domain_name'] ?? null) !== $domain
                || ($quote['currency'] ?? null) !== 'PKR'
                || ($quote['period_months'] ?? null) !== 12
                || ($quote['provider'] ?? null) !== 'dynadot'
                || ($quote['provider_currency'] ?? null) !== 'USD'
                || ! is_int($quote['unit_price_minor'] ?? null)
                || $quote['unit_price_minor'] <= 0
                || ! is_int($quote['renewal_price_minor'] ?? null)
                || $quote['renewal_price_minor'] <= 0
                || ! is_int($quote['provider_cost_minor'] ?? null)
                || $quote['provider_cost_minor'] <= 0
                || ! is_numeric($quote['exchange_rate'] ?? null)
            ) {
                $this->invalid("Could not confirm a valid price for {$domain}.");
            }

            // Compare financial fields only. Fresh timestamps naturally differ.
            $normalized[$domain] = [
                'currency' => $quote['currency'],
                'unit_price_minor' => $quote['unit_price_minor'],
                'renewal_price_minor' => $quote['renewal_price_minor'],
                'provider' => $quote['provider'],
                'provider_currency' => $quote['provider_currency'],
                'provider_cost_minor' => $quote['provider_cost_minor'],
                'exchange_rate' => (string) $quote['exchange_rate'],
            ];
        }

        return $normalized;
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['checkout' => $message]);
    }
}
