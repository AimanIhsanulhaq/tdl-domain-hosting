<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DomainSearchController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CustomerManagementController;
use App\Http\Controllers\Webhooks\SafepayWebhookController;
use App\Http\Controllers\Customer\CartController;

Route::view('/', 'welcome')->name('home');

// Public domain search.
Route::post('/domain-search', [
    DomainSearchController::class,
    'checkDomain',
])
    ->middleware('throttle:10,1')
    ->name('domain-search.check');

Route::get('/domain-search/status/{searchId}', [
    DomainSearchController::class,
    'domainSearchStatus',
])
    ->middleware('throttle:60,1')
    ->whereUuid('searchId')
    ->name('domain-search.status');

Route::middleware(['auth', 'account.active', 'verified'])->group(function () {

    // Redirect each authenticated user to their correct dashboard.
    Route::get('/dashboard', function () {
        $user = request()->user();

        if ($user->hasAnyRole(['super-admin', 'admin'])) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->hasRole('support-staff')) {
            return redirect()->route('support.dashboard');
        }

        if ($user->hasRole('customer')) {
            return redirect()->route('customer.dashboard');
        }

        abort(403, 'Your account does not have an assigned role.');
    })->name('dashboard');

    // Administration area.
    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:super-admin|admin')
        ->group(function () {
            Route::view('/dashboard', 'dashboard')
                ->name('dashboard');
            Route::get('/users', [UserManagementController::class, 'index'])
                ->middleware('permission:customers.view')
                ->name('users.index');

            Route::get('/users/create', [UserManagementController::class, 'create'])
                ->middleware('permission:users.manage')
                ->name('users.create');

            Route::post('/users', [UserManagementController::class, 'store'])
                ->middleware('permission:users.manage')
                ->name('users.store');
 
            Route::get('/users/{user}', [UserManagementController::class, 'show'])
                ->middleware('permission:users.manage')
                ->whereNumber('user')
                ->name('users.show');

            Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])
                ->middleware('permission:users.manage')
                ->whereNumber('user')
                ->name('users.edit');

            Route::put('/users/{user}', [UserManagementController::class, 'update'])
                ->middleware('permission:users.manage')
                ->whereNumber('user')
                ->name('users.update');

            Route::get('/audit-logs', [AuditLogController::class, 'index'])
                ->middleware('permission:audit-logs.view')
                ->name('audit-logs.index');

            Route::get('/audit-logs/{activityLog}', [AuditLogController::class, 'show'])
                ->middleware('permission:audit-logs.view')
                ->whereNumber('activityLog')
                ->name('audit-logs.show');

        });
    
    // Customer management for authorized administrators and support staff.
    Route::prefix('admin/customers')
        ->name('admin.customers.')
        ->middleware('role:super-admin|admin|support-staff')
        ->group(function () {
            Route::get('/', [
                CustomerManagementController::class,
                'index',
            ])
                ->middleware('permission:customers.view')
                ->name('index');

            Route::get('/{user}', [
                CustomerManagementController::class,
                'show',
            ])
                ->middleware('permission:customers.view')
                ->whereNumber('user')
                ->name('show');

            Route::patch('/{user}/status', [
                CustomerManagementController::class,
                'updateStatus',
            ])
                ->middleware('permission:customers.manage')
                ->whereNumber('user')
                ->name('status');
        });

    // Customer area.
    Route::prefix('customer')
        ->name('customer.')
        ->middleware('role:customer')
        ->group(function () {

            Route::view('/dashboard', 'dashboard')
                ->name('dashboard');

            // Shopping cart.
            Route::get('/cart', [
                CartController::class,
                'index',
            ])->name('cart.index');

            Route::post('/cart/domains', [
                CartController::class,
                'store',
            ])
                ->middleware('throttle:10,1')
                ->name('cart.domains.store');

            Route::delete('/cart/items/{item}', [
                CartController::class,
                'destroy',
            ])
                ->whereNumber('item')
                ->middleware('throttle:30,1')
                ->name('cart.items.destroy');

            require __DIR__.'/customer-checkout.php';
        });

    // Support staff area.
    Route::prefix('support')
        ->name('support.')
        ->middleware('role:super-admin|admin|support-staff')
        ->group(function () {
            Route::view('/dashboard', 'dashboard')
                ->name('dashboard');
        });
});

Route::post(
    '/webhooks/payments/safepay',
    SafepayWebhookController::class
)
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ])
    ->name('webhooks.payments.safepay');

/*
|--------------------------------------------------------------------------
| Local Safepay Sandbox Testing
|--------------------------------------------------------------------------
|
| Temporary routes for hosted checkout integration testing.
| These routes must not perform financial fulfillment.
|
*/

if (
    app()->environment('local') &&
    config('services.safepay.environment') === 'sandbox'
) {
    Route::get('/sandbox/safepay/success', function () {
        return response()->json([
            'message' => 'Returned from Safepay checkout.',
            'payment_verified' => false,
        ])->header('Cache-Control', 'no-store');
    })->name('sandbox.safepay.success');

    Route::get('/sandbox/safepay/cancel', function () {
        return response()->json([
            'message' => 'Returned from cancelled checkout.',
            'payment_verified' => false,
        ])->header('Cache-Control', 'no-store');
    })->name('sandbox.safepay.cancel');
}

require __DIR__.'/settings.php';
