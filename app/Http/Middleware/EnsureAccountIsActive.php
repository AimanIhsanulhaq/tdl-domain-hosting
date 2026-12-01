<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Allow requests that do not have an authenticated user.
        // The auth middleware handles unauthenticated access.
        if (! $user) {
            return $next($request);
        }

        // Fail closed if the status is missing or invalid.
        if ($user->account_status !== 'active') {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Your account is inactive or suspended. Please contact support for assistance.',
                ]);
        }

        return $next($request);
    }
}