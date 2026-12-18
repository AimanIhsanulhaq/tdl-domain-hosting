<?php

namespace App\Policies;

use App\Models\HostingAccount;
use App\Models\User;

class HostingAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('hosting.view')
            || $user->can('hosting.view-own');
    }

    public function view(
        User $user,
        HostingAccount $account
    ): bool {
        return $user->can('hosting.view')
            || (
                $user->can('hosting.view-own')
                && $account->orderItem->order->user_id === $user->id
            );
    }

    public function update(
        User $user,
        HostingAccount $account
    ): bool {
        return $user->can('hosting.manage');
    }
}
