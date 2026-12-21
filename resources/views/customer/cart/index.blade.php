<x-layouts::app :title="__('Shopping Cart')">

    @php
        $money = fn ($minor) =>
            number_format($minor / 100, 2);
    @endphp

    <div class="mx-auto w-full max-w-7xl space-y-8">

        {{-- Page heading --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="mb-3 flex items-center gap-2 text-xs font-medium">
                    <span class="text-[#62b6cb]">Shopping cart</span>
                    <span class="text-zinc-400">/</span>
                    <span class="text-zinc-500">Checkout</span>
                    <span class="text-zinc-400">/</span>
                    <span class="text-zinc-500">Payment</span>
                </div>

                <h1 class="text-3xl font-semibold tracking-tight text-zinc-900 dark:text-white">
                    Your shopping cart
                </h1>

                <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">
                    Review your selected products before checkout.
                </p>
            </div>

            <a href="{{ route('home') }}"
               class="rounded-xl border border-zinc-200 px-4 py-2.5 text-sm font-medium transition hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">
                Continue shopping
            </a>
        </div>

        <!-- @error('checkout')
            <div
                role="alert"
                class="mt-4 rounded-xl border border-amber-200
                    bg-amber-50 p-4 text-sm text-amber-800"
            >
                {{ $message }}
            </div>
        @enderror -->

        {{-- Notifications --}}
        @if (session('success'))
            <div role="status"
                 class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert"
                 class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        @if ($summary['item_count'] > 0)

            <div class="grid items-start gap-6 xl:grid-cols-3">

                {{-- Cart items --}}
                <div class="space-y-4 xl:col-span-2">

                    <div class="overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">

                        <div class="flex items-center justify-between border-b border-zinc-100 px-6 py-5 dark:border-zinc-800">
                            <h2 class="font-semibold">
                                Selected products
                            </h2>

                            <span class="rounded-full bg-[#bee9e8]/40 px-3 py-1 text-xs font-semibold text-[#1b4965] dark:text-[#bee9e8]">
                                {{ $summary['item_count'] }} items
                            </span>
                        </div>

                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800">

                            @foreach ($cart->items as $item)

                                <article class="p-5 sm:p-6">

                                    <div class="flex flex-wrap items-start gap-4">

                                        <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-[#bee9e8]/50 text-[#1b4965] dark:text-[#bee9e8]">

                                            <svg class="size-6"
                                                 viewBox="0 0 24 24"
                                                 fill="none"
                                                 stroke="currentColor"
                                                 stroke-width="1.6"
                                                 aria-hidden="true">
                                                <circle cx="12" cy="12" r="9"/>
                                                <path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/>
                                            </svg>

                                        </div>

                                        <div class="min-w-0 flex-1">

                                            <h3 class="break-all text-base font-semibold">
                                                {{ $item->domain_name ?? $item->description }}
                                            </h3>

                                            <p class="mt-1 text-sm text-zinc-500">
                                                {{ $item->item_type === \App\Enums\CommerceItemType::DomainRegistration
                                                    ? 'Domain registration'
                                                    : 'Web hosting' }}
                                                · {{ $item->period_months }} months
                                            </p>

                                            <div class="mt-3 inline-flex rounded-md bg-zinc-100 px-2.5 py-1 text-xs text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                                First billing period
                                            </div>

                                        </div>

                                        <div class="text-right">

                                            <div class="font-semibold tabular-nums">
                                                {{ $summary['currency'] }}
                                                {{ $money($item->unit_price_minor) }}
                                            </div>

                                            @if ($item->renewal_price_minor !== null)
                                                <p class="mt-1 text-xs text-zinc-500">
                                                    Renews at
                                                    {{ $summary['currency'] }}
                                                    {{ $money($item->renewal_price_minor) }}
                                                </p>
                                            @endif

                                        </div>

                                    </div>

                                    <div class="mt-4 flex items-center justify-between gap-3">

                                        <p class="text-xs text-zinc-500">
                                            Price and availability subject to confirmation.
                                        </p>

                                        <form method="POST"
                                              action="{{ route('customer.cart.items.destroy', $item->id) }}">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-medium text-red-600 transition hover:bg-red-50 dark:hover:bg-red-950/30">

                                                <svg class="size-4"
                                                     viewBox="0 0 24 24"
                                                     fill="none"
                                                     stroke="currentColor"
                                                     stroke-width="1.7"
                                                     aria-hidden="true">
                                                    <path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/>
                                                </svg>

                                                Remove
                                            </button>

                                        </form>

                                    </div>

                                </article>

                            @endforeach

                        </div>
                    </div>

                    <div class="rounded-xl border border-[#62b6cb]/30 bg-[#bee9e8]/10 p-4 text-sm text-zinc-600 dark:text-zinc-300">
                        Domain names are not reserved by adding them to your cart.
                        Availability and pricing will be checked again before payment.
                    </div>

                </div>

                {{-- Order summary --}}
                <aside class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 xl:sticky xl:top-6">

                    <h2 class="text-lg font-semibold">
                        Order summary
                    </h2>

                    <div class="mt-6 space-y-4 text-sm">

                        <div class="flex justify-between gap-3">
                            <span class="text-zinc-500">
                                Subtotal
                            </span>
                            <span class="font-medium tabular-nums">
                                {{ $summary['currency'] }}
                                {{ $money($summary['subtotal_minor']) }}
                            </span>
                        </div>

                        <div class="flex justify-between gap-3">
                            <span class="text-zinc-500">
                                Discount
                            </span>
                            <span class="tabular-nums">
                                {{ $summary['currency'] }}
                                {{ $money($summary['discount_minor']) }}
                            </span>
                        </div>

                    </div>

                    <div class="mt-6 border-t border-zinc-200 pt-5 dark:border-zinc-700">

                        <p class="text-sm text-zinc-500">
                            Estimated total
                        </p>

                        <p class="mt-1 text-2xl font-semibold tracking-tight tabular-nums">
                            {{ $summary['currency'] }}
                            {{ $money($summary['total_minor']) }}
                        </p>

                    </div>

                    @if (\Illuminate\Support\Facades\Route::has('customer.checkout.index'))

                        <a href="{{ route('customer.checkout.index') }}"
                           class="mt-6 flex w-full items-center justify-center rounded-xl bg-[#1b4965] px-5 py-3.5 text-sm font-semibold text-white transition hover:bg-[#153b52]">
                            Proceed to checkout
                        </a>

                    @else

                        <a
                            href="{{ route('customer.checkout.review') }}"
                            class="inline-flex w-full items-center justify-center
                                rounded-xl bg-[#1b4965] px-4 py-3 text-sm
                                font-semibold text-white transition
                                hover:bg-[#163d55]"
                        >
                            Proceed to checkout
                        </a>

                    @endif

                    <div class="mt-5 flex items-center justify-center gap-2 text-xs text-zinc-500">
                        <svg class="size-4 text-emerald-600"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             aria-hidden="true">
                            <rect x="5" y="10" width="14" height="11" rx="2"/>
                            <path d="M8 10V6a4 4 0 0 1 8 0v4"/>
                        </svg>
                        Secure hosted payments
                    </div>

                </aside>

            </div>

        @else

            {{-- Empty cart --}}
            <div class="rounded-2xl border border-dashed border-zinc-300 bg-white px-6 py-20 text-center dark:border-zinc-700 dark:bg-zinc-900">

                <div class="mx-auto flex size-16 items-center justify-center rounded-2xl bg-[#bee9e8]/50 text-[#1b4965] dark:text-[#bee9e8]">
                    <svg class="size-8"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.5"
                         aria-hidden="true">
                        <path d="M3 3h2l2.4 12h11.8l2-8H6"/>
                        <circle cx="9" cy="20" r="1"/>
                        <circle cx="18" cy="20" r="1"/>
                    </svg>
                </div>

                <h2 class="mt-5 text-xl font-semibold">
                    Your cart is empty
                </h2>

                <p class="mx-auto mt-2 max-w-sm text-sm leading-6 text-zinc-500">
                    Find the perfect domain for your business
                    and add it to your shopping cart.
                </p>

                <a href="{{ route('home') }}"
                   class="mt-6 inline-flex rounded-xl bg-[#1b4965] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#153b52]">
                    Explore domains
                </a>

            </div>

        @endif

    </div>

</x-layouts::app>