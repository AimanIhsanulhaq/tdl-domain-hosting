<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $this->get(route('dashboard'))
        ->assertRedirect(route('login'));
});

test('authenticated users are redirected to their role dashboard', function (
    string $role,
    string $dashboard
) {
    $user = User::factory()->create();

    $user->assignRole($role);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route($dashboard));

    $this->get(route($dashboard))
        ->assertOk();

})->with([
    'super admin' => ['super-admin', 'admin.dashboard'],
    'admin' => ['admin', 'admin.dashboard'],
    'support staff' => ['support-staff', 'support.dashboard'],
    'customer' => ['customer', 'customer.dashboard'],
]);

test('authenticated users without a role cannot access the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertForbidden();
});

test('customers cannot access the admin dashboard', function () {
    $user = User::factory()->create();

    $user->assignRole('customer');

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('customers cannot access the support dashboard', function () {
    $user = User::factory()->create();

    $user->assignRole('customer');

    $this->actingAs($user)
        ->get(route('support.dashboard'))
        ->assertForbidden();
});

test('support staff cannot access the admin dashboard', function () {
    $user = User::factory()->create();

    $user->assignRole('support-staff');

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});