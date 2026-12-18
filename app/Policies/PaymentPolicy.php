<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('payments.view')
            || $user->can('payments.view-own');
    }

    public function view(User $user, Payment $payment): bool
    {
        return $user->can('payments.view')
            || (
                $user->can('payments.view-own')
                && $payment->order->user_id === $user->id
            );
    }

    public function reconcile(User $user, Payment $payment): bool
    {
        return $user->can('payments.manage');
    }
}
