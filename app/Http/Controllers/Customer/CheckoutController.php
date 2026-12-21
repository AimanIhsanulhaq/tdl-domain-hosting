<?php

namespace App\Http\Controllers\Customer;

use App\Enums\CommerceEnvironment;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\Commerce\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    private const SESSION_KEY = 'domnex.checkout.review';

    public function review(Request $request, CheckoutService $checkout): View|RedirectResponse
    {
        $user = $this->customer($request);

        try {
            $review = $checkout->review($user);
        } catch (ValidationException $exception) {
            $request->session()->forget(self::SESSION_KEY);
            return redirect()->route('customer.cart.index')->withErrors($exception->errors());
        }

        $request->session()->put(self::SESSION_KEY, $review);

        return view('customer.checkout.review', compact('review'));
    }

    public function store(Request $request, CheckoutService $checkout): RedirectResponse
    {
        $user = $this->customer($request);

        $key = $request->validate(['checkout_key' => ['required', 'uuid']])['checkout_key'];

        // Repeated browser submissions can only resume their own existing order.
        $existing = Order::query()
            ->where('user_id', $user->id)
            ->where('environment', CommerceEnvironment::Sandbox->value)
            ->where('checkout_key', $key)
            ->first();

        if ($existing) {
            return redirect()->route('customer.orders.show', $existing->uuid);
        }

        $review = $request->session()->get(self::SESSION_KEY);

        if (
            ! is_array($review)
            || ($review['key'] ?? null) !== $key
            || ($review['user_id'] ?? null) !== $user->id
            || now()->timestamp >= ($review['expires_at'] ?? 0)
        ) {
            return redirect()->route('customer.checkout.review')
                ->withErrors(['checkout' => 'Your checkout review has expired. Please review the latest prices.']);
        }

        // Only validated contact information is accepted from the request.
        // Amounts, currency, domains, owner and gateway are server-controlled.
        $billing = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:254'],
            'phone' => ['required', 'string', 'regex:/^[+][1-9][0-9]{7,14}$/D'],
            'address_line1' => ['required', 'string', 'max:200'],
            'address_line2' => ['nullable', 'string', 'max:200'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:20'],
            'country' => ['required', 'string', 'regex:/^[A-Z]{2}$/D'],
            'agree' => ['accepted'],
        ]);

        unset($billing['agree']);

        try {
            $result = $checkout->place($user, $review, $billing);
        } catch (ValidationException $exception) {
            $request->session()->forget(self::SESSION_KEY);
            return redirect()->route('customer.checkout.review')
                ->withErrors($exception->errors());
        }

        $request->session()->forget(self::SESSION_KEY);

        if ($result['checkout_url'] !== null) {
            // Adapter produced and validated the hosted URL; never use a browser URL.
            return redirect()->away($result['checkout_url']);
        }

        return redirect()->route('customer.orders.show', $result['order']->uuid);
    }

    public function index(Request $request): View
    {
        $user = $this->customer($request);

        $orders = Order::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->paginate(15);

        return view('customer.checkout.orders', compact('orders'));
    }

    public function show(Request $request, string $uuid): View
    {
        $user = $this->customer($request);

        $order = Order::query()
            ->where('user_id', $user->id)
            ->where('uuid', $uuid)
            ->with(['items', 'payments' => fn ($query) => $query->latest('id')])
            ->firstOrFail();

        // A browser return or cancellation is never evidence of a payment.
        // This GET route deliberately does not update any financial state.
        return view('customer.checkout.order', compact('order'));
    }

    private function customer(Request $request): User
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User
            && $user->hasRole('customer')
            && ! $user->hasAnyRole(['super-admin', 'admin', 'support-staff'])
            && $user->can('orders.view-own')
            && $user->account_status === 'active'
            && $user->hasVerifiedEmail(),
            403
        );

        return $user;
    }
}
