<?php

use App\Http\Controllers\Customer\CheckoutController;
use Illuminate\Support\Facades\Route;

// Require only INSIDE the existing protected customer route group.
Route::middleware('permission:orders.view-own')->group(function (): void {
    Route::get('/checkout', [CheckoutController::class, 'review'])
        ->middleware('throttle:10,1')
        ->name('checkout.review');

    Route::post('/checkout', [CheckoutController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('checkout.store');

    Route::get('/orders', [CheckoutController::class, 'index'])
        ->name('orders.index');

    Route::get('/orders/{uuid}', [CheckoutController::class, 'show'])
        ->whereUuid('uuid')
        ->name('orders.show');

    Route::post(
        '/orders/{uuid}/verify-payment',
        \App\Http\Controllers\Customer\OrderPaymentVerificationController::class
    )
        ->middleware([
            'permission:payments.view-own',
            'throttle:3,1',
        ])
        ->whereUuid('uuid')
        ->name('orders.verify-payment');
});
