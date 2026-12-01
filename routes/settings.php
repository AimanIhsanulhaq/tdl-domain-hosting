<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authenticated account settings
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::livewire('settings/profile', 'pages::settings.profile')
        ->name('profile.edit');
});

/*
|--------------------------------------------------------------------------
| Verified account settings
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'account.active', 'verified'])->group(function () {
    Route::livewire('settings/appearance', 'pages::settings.appearance')
        ->name('appearance.edit');

    Route::livewire('settings/security', 'pages::settings.security')
        ->middleware(['password.confirm'])
        ->name('security.edit');
});

/*
|--------------------------------------------------------------------------
| Passkey endpoint discovery
|--------------------------------------------------------------------------
*/

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
