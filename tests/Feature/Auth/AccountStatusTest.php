<?php

use App\Models\User;

test('active customers can access their dashboard', function () {
    $user = User::factory()->create([
        'account_status' => 'active',
    ]);

    $user->assignRole('customer');

    $this->actingAs($user)
        ->get(route('customer.dashboard'))
        ->assertOk();

    $this->assertAuthenticatedAs($user);
});

test('non-active accounts cannot access protected routes', function (
    string $status
) {
    $user = User::factory()->create([
        'account_status' => $status,
    ]);

    $user->assignRole('customer');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email']);

    $this->assertGuest();

})->with([
    'inactive',
    'suspended',
]);