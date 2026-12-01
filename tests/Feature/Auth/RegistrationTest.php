<?php

use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $this->get(route('register'))
        ->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();

    $user = User::where('email', 'test@example.com')
        ->firstOrFail();

    expect($user->hasRole('customer'))->toBeTrue();

    expect($user->hasRole('admin'))->toBeFalse();

    expect($user->hasRole('super-admin'))->toBeFalse();

    expect($user->account_status)->toBe('active');

    expect($user->hasVerifiedEmail())->toBeFalse();
});

test('public registration cannot assign privileged roles', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test Customer',
        'email' => 'customer@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'super-admin',
        'roles' => ['super-admin'],
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'customer@example.com')
        ->firstOrFail();

    expect($user->getRoleNames()->all())
        ->toBe(['customer']);
});