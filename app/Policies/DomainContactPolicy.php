<?php

namespace App\Policies;

use App\Models\DomainContact;
use App\Models\User;

class DomainContactPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('customer');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('customer');
    }

    public function view(User $user, DomainContact $contact): bool
    {
        return $user->hasRole('customer')
            && $contact->user_id === $user->id;
    }

    public function update(User $user, DomainContact $contact): bool
    {
        return $this->view($user, $contact);
    }

    public function delete(User $user, DomainContact $contact): bool
    {
        return $this->view($user, $contact);
    }
}
