<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('invoices.view')
            || $user->can('invoices.view-own');
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $user->can('invoices.view')
            || (
                $user->can('invoices.view-own')
                && $invoice->order->user_id === $user->id
            );
    }

    public function download(User $user, Invoice $invoice): bool
    {
        return $this->view($user, $invoice);
    }
}
