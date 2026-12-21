<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Commerce\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CartController extends Controller
{
    public function index(
        Request $request,
        CartService $cartService
    ) {
        return response()->view('customer.cart.index', [
            'cart' => $cartService->getCart($request->user()),
            'summary' => $cartService->summary($request->user()),
        ])->withHeaders([
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function store(
        Request $request,
        CartService $cartService
    ) {
        $validated = $request->validate([
            'domain' => ['required', 'string', 'max:253'],
        ]);

        try {
            $cartService->addDomain(
                $request->user(),
                $validated['domain']
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (RuntimeException $exception) {
            Log::warning('Could not add domain to cart.', [
                'user_id' => $request->user()->id,
                'exception' => $exception::class,
            ]);

            return back()->withErrors([
                'cart' => 'We could not confirm the domain price. Please try again.',
            ]);
        }

        return redirect()
            ->route('customer.cart.index')
            ->with('success', 'Domain added to your cart.');
    }

    public function destroy(
        Request $request,
        int $item,
        CartService $cartService
    ) {
        $cartService->removeItem(
            $request->user(),
            $item
        );

        return redirect()
            ->route('customer.cart.index')
            ->with('success', 'Item removed from your cart.');
    }
}