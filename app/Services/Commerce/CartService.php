<?php

namespace App\Services\Commerce;

use App\Enums\CommerceItemType;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function __construct(
        private readonly DomainPricingService $pricing,
    ) {}

    private function authorizeCustomer(User $user): void
    {
        abort_unless(
            $user->hasRole('customer') &&
            $user->account_status === 'active' &&
            $user->hasVerifiedEmail(),
            403
        );
    }

    public function getCart(User $user): ?Cart
    {
        $this->authorizeCustomer($user);

        return Cart::query()
            ->where('user_id', $user->id)
            ->with('items')
            ->first();
    }

    public function count(User $user): int
    {
        return $this->getCart($user)?->items->count() ?? 0;
    }

    public function addDomain(
        User $user,
        string $domain
    ): CartItem {
        $this->authorizeCustomer($user);

        $domain = strtolower(trim($domain));

        if (! preg_match(
            '/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.[a-z]{2,63}$/D',
            $domain
        )) {
            throw ValidationException::withMessages([
                'domain' => 'Please enter a valid domain name.',
            ]);
        }

        $itemKey = 'domain:'.$domain;

        // Avoid unnecessary registrar requests for existing items.
        $existing = $this->getCart($user)
            ?->items
            ->firstWhere('item_key', $itemKey);

        if ($existing) {
            return $existing;
        }

        // External requests must remain outside DB transactions.
        $quote = $this->pricing->quote($domain);

        return DB::transaction(function () use (
            $user,
            $domain,
            $itemKey,
            $quote
        ) {
            // Serialize cart mutations for this customer.
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            $this->authorizeCustomer($lockedUser);

            $cart = Cart::query()
                ->where('user_id', $lockedUser->id)
                ->lockForUpdate()
                ->first();

            if (! $cart) {
                $cart = Cart::forceCreate([
                    'user_id' => $lockedUser->id,
                    'currency' => $quote['currency'],
                ]);
            }

            if ($cart->currency !== $quote['currency']) {
                throw ValidationException::withMessages([
                    'cart' => 'Your cart uses a different currency.',
                ]);
            }

            $existing = $cart->items()
                ->where('item_key', $itemKey)
                ->first();

            if ($existing) {
                return $existing;
            }

            if (
                $cart->items()->count() >=
                (int) config('commerce.cart.max_items', 20)
            ) {
                throw ValidationException::withMessages([
                    'cart' => 'Your shopping cart is full.',
                ]);
            }

            return CartItem::forceCreate([
                'cart_id' => $cart->id,

                'item_type' =>
                    CommerceItemType::DomainRegistration,

                'item_key' => $itemKey,
                'domain_name' => $domain,
                'description' => $domain.' registration',

                'period_months' => 12,

                'unit_price_minor' =>
                    $quote['unit_price_minor'],

                'renewal_price_minor' =>
                    $quote['renewal_price_minor'],

                'configuration' => [
                    'provider' => $quote['provider'],

                    'provider_currency' =>
                        $quote['provider_currency'],

                    'provider_cost_minor' =>
                        $quote['provider_cost_minor'],

                    'exchange_rate' =>
                        $quote['exchange_rate'],

                    'registration_usd_minor' =>
                        $quote['registration_usd_minor'],

                    'renewal_usd_minor' =>
                        $quote['renewal_usd_minor'],
                ],

                'price_checked_at' =>
                    $quote['price_checked_at'],
            ]);
        }, 3);
    }

    public function removeItem(
        User $user,
        int $itemId
    ): void {
        $this->authorizeCustomer($user);

        DB::transaction(function () use ($user, $itemId) {
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            $this->authorizeCustomer($lockedUser);

            $cart = Cart::query()
                ->where('user_id', $lockedUser->id)
                ->lockForUpdate()
                ->firstOrFail();

            $cart->items()
                ->whereKey($itemId)
                ->firstOrFail()
                ->delete();
        }, 3);
    }

    public function summary(User $user): array
    {
        $cart = $this->getCart($user);

        $items = $cart?->items ?? collect();

        return [
            'currency' => $cart?->currency
                ?? config('commerce.currency'),

            'item_count' => $items->count(),

            'subtotal_minor' => (int) $items->sum(
                'unit_price_minor'
            ),

            'discount_minor' => 0,
            'tax_minor' => 0,

            'total_minor' => (int) $items->sum(
                'unit_price_minor'
            ),
        ];
    }
}