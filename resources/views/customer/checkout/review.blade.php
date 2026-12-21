<x-layouts::app :title="__('Checkout')">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <nav aria-label="Checkout progress" class="flex gap-2 text-xs text-slate-500">
            <a class="hover:underline" href="{{ route('customer.cart.index') }}">Shopping cart</a>
            <span>/</span><span aria-current="step" class="font-semibold text-[#1b4965]">Checkout</span>
            <span>/</span><span>Payment</span>
        </nav>
        <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-3xl font-semibold tracking-tight text-slate-950">Checkout</h1>
                <p class="mt-2 text-sm text-slate-500">Confirm your details and review the final sandbox price.</p>
            </div>
            <a href="{{ route('customer.cart.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-[#1b4965]">Back to cart</a>
        </div>

        <div class="mt-6 rounded-xl border border-cyan-200 bg-cyan-50 px-4 py-3 text-sm text-[#1b4965]">
            Sandbox checkout. No real money or domain registration will occur. Use fictional contact information and test cards.
        </div>

        @if ($errors->any())
            <div role="alert" class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('customer.checkout.store') }}" class="mt-6 grid items-start gap-6 lg:grid-cols-3">
            @csrf
            <input type="hidden" name="checkout_key" value="{{ $review['key'] }}">

            <section class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-2">
                <h2 class="text-lg font-semibold text-[#1b4965]">Billing and registrant details</h2>
                <p class="mt-1 text-sm text-slate-500">For this sandbox stage, the same contact is used for billing and the future registration snapshot.</p>

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    @foreach ([
                        'first_name' => ['First name', 'text', 'given-name'],
                        'last_name' => ['Last name', 'text', 'family-name'],
                        'email' => ['Email address', 'email', 'email'],
                        'phone' => ['Phone (e.g. +923001234567)', 'tel', 'tel'],
                        'address_line1' => ['Street address', 'text', 'address-line1'],
                        'address_line2' => ['Address line 2 (optional)', 'text', 'address-line2'],
                        'city' => ['City', 'text', 'address-level2'],
                        'state' => ['State / province', 'text', 'address-level1'],
                        'postal_code' => ['Postal code', 'text', 'postal-code'],
                        'country' => ['Country code (e.g. PK)', 'text', 'country'],
                    ] as $name => [$label, $type, $autocomplete])
                        <div>
                            <label for="{{ $name }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
                            <input type="{{ $type }}" name="{{ $name }}" id="{{ $name }}"
                                autocomplete="{{ $autocomplete }}"
                                value="{{ old($name, $name === 'country' ? 'PK' : '') }}"
                                @if($name !== 'address_line2') required @endif
                                @if($name === 'country') maxlength="2" pattern="[A-Z]{2}" @endif
                                class="mt-2 w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#62b6cb] focus:outline-none focus:ring-1 focus:ring-[#62b6cb]">
                        </div>
                    @endforeach
                </div>
                <label class="mt-6 flex items-start gap-3 text-sm leading-6 text-slate-600">
                    <input type="checkbox" name="agree" value="1" required class="mt-1 rounded border-slate-300 text-[#1b4965]">
                    <span>I confirm these details and the displayed total. I understand domains are not reserved until registration is completed and this is a sandbox test.</span>
                </label>
            </section>

            <aside class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
                <h2 class="text-lg font-semibold text-[#1b4965]">Order summary</h2>

                @foreach ($review['quotes'] as $domain => $quote)
                    <div class="border-b border-slate-100 pb-3">
                        <div class="flex items-start justify-between gap-3">
                            <span class="min-w-0 break-all text-sm font-medium text-slate-800">{{ $domain }}</span>
                            <span class="shrink-0 text-sm font-semibold text-[#1b4965]">PKR {{ number_format($quote['unit_price_minor'] / 100, 2) }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">12 months · Renewal estimate PKR {{ number_format($quote['renewal_price_minor'] / 100, 2) }}</p>
                    </div>
                @endforeach
                <div class="flex justify-between gap-2 text-sm text-slate-500">
                    <span>Subtotal</span><span>PKR {{ number_format($review['total_minor'] / 100, 2) }}</span>
                </div>
                <div class="flex justify-between gap-2 text-sm text-slate-500"><span>Discount / tax (sandbox)</span><span>PKR 0.00</span></div>
                <div class="border-t border-slate-200 pt-4">
                    <p class="text-sm text-slate-500">Total</p>
                    <p class="mt-1 text-2xl font-semibold tracking-tight text-[#1b4965]">PKR {{ number_format($review['total_minor'] / 100, 2) }}</p>
                </div>
                @if (array_sum(array_column($review['cart'], 'unit_price_minor')) !== $review['total_minor'])
                    <p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-800">Prices have changed since items were added to the cart. Please confirm the updated total above.</p>
                @endif
                <button type="submit" class="w-full rounded-xl bg-[#1b4965] px-4 py-3 text-sm font-semibold text-white hover:bg-[#163d55]">Continue to secure payment</button>
                <p class="text-center text-xs leading-5 text-slate-500">Card details are entered on the hosted payment page. Your reviewed quote is valid for 5 minutes.</p>
            </aside>
        </form>
    </div>
</x-layouts::app>
