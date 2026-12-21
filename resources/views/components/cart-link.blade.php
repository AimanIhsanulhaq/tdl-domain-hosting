@auth
    @if (
        auth()->user()->hasRole('customer') &&
        auth()->user()->account_status === 'active' &&
        auth()->user()->hasVerifiedEmail()
    )

        @php
            $cartCount = app(
                \App\Services\Commerce\CartService::class
            )->count(auth()->user());
        @endphp

        <a href="{{ route('customer.cart.index') }}"
           class="relative inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition hover:bg-zinc-100 dark:hover:bg-zinc-800"
           aria-label="Shopping cart, {{ $cartCount }} items">

            <svg class="size-5"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7"
                 aria-hidden="true">
                <path d="M3 3h2l2.4 12h11.8l2-8H6"/>
                <circle cx="9" cy="20" r="1"/>
                <circle cx="18" cy="20" r="1"/>
            </svg>

            <span>Cart</span>

            @if ($cartCount > 0)
                <span class="flex min-w-5 items-center justify-center rounded-full bg-[#1b4965] px-1.5 py-0.5 text-xs font-semibold text-white">
                    {{ $cartCount }}
                </span>
            @endif

        </a>

    @endif
@endauth