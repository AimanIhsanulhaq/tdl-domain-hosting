<?php

namespace App\Policies;

use App\Models\DomainRegistration;
use App\Models\User;

class DomainRegistrationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('domains.view')
            || $user->can('domains.view-own');
    }

    public function view(
        User $user,
        DomainRegistration $domain
    ): bool {
        return $user->can('domains.view')
            || (
                $user->can('domains.view-own')
                && $domain->orderItem->order->user_id === $user->id
            );
    }

    public function updateNameservers(
        User $user,
        DomainRegistration $domain
    ): bool {
        return $user->can('domains.manage')
            || (
                $user->can('domains.view-own')
                && $domain->orderItem->order->user_id === $user->id
            );
    }

    public function reconcile(
        User $user,
        DomainRegistration $domain
    ): bool {
        return $user->can('domains.manage');
    }
}
