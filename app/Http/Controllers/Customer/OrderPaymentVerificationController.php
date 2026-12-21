<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\Payments\PaymentReconciliationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderPaymentVerificationController extends Controller
{
    public function __invoke(Request $request, string $uuid, PaymentReconciliationService $reconciliation): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User
            && $user->hasRole('customer')
            && ! $user->hasAnyRole(['super-admin', 'admin', 'support-staff'])
            && $user->account_status === 'active'
            && $user->hasVerifiedEmail()
            && $user->can('orders.view-own')
            && $user->can('payments.view-own'),
            403
        );

        $order = Order::query()->where('user_id', $user->id)->where('uuid', $uuid)->firstOrFail();
        $result = $reconciliation->reconcile($order->id, $user);

        $message = match ($result) {
            'verified', 'already_paid' => 'Your sandbox payment has been verified successfully.',
            'unconfirmed' => 'The provider has not confirmed a full captured payment. Do not pay again while this order is unresolved.',
            'busy' => 'This payment is already being checked. Please try again shortly.',
            'no_reference' => 'The payment reference is missing. Please contact support; do not pay again.',
            'ineligible' => 'This order is not eligible for automatic payment verification.',
            default => 'Payment verification is temporarily unavailable. Your order is unchanged. Please try again later.',
        };

        return redirect()->route('customer.orders.show', $order->uuid)
            ->with('payment_verification_message', $message)
            ->with('payment_verification_success', in_array($result, ['verified', 'already_paid'], true));
    }
}
