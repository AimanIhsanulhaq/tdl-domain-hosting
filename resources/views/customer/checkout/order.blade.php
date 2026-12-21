<x-layouts::app :title="__('Order details')">
    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('customer.orders.index') }}" class="text-sm font-medium text-[#1b4965] hover:underline">Back to orders</a>
        <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-3xl font-semibold tracking-tight text-slate-950">Order details</h1>
                <p class="mt-2 break-all text-sm text-slate-500">{{ $order->order_number }}</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700">{{ str($order->status->value)->replace('_', ' ')->headline() }}</span>
        </div>

        @if($order->environment === \App\Enums\CommerceEnvironment::Sandbox)
            <p class="mt-4 rounded-xl border border-cyan-200 bg-cyan-50 p-4 text-sm text-[#1b4965]">Sandbox order — no live domain registration will occur.</p>
        @endif

        @if($order->status === \App\Enums\OrderStatus::PaymentProcessing)
            <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p class="font-semibold">Awaiting payment verification</p>
                <p class="mt-1 leading-6">Returning from the payment page does not confirm payment. Verification and reconciliation will confirm your order. Do not pay again while this payment is unresolved.</p>
            </div>
        @endif

        @include('customer.checkout.payment-verification')

        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="text-lg font-semibold text-[#1b4965]">Products</h2>
            @foreach($order->items as $item)
                <div class="flex flex-wrap justify-between gap-4 border-b border-slate-100 py-4">
                    <div>
                        <p class="break-all text-sm font-semibold text-slate-900">{{ $item->domain_name ?? $item->description }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $item->period_months }} months · {{ str($item->fulfillment_status->value)->headline() }}</p>
                    </div>
                    <p class="text-sm font-semibold text-[#1b4965]">{{ $item->currency }} {{ number_format($item->total_minor / 100, 2) }}</p>
                </div>
            @endforeach
            <div class="flex justify-between pt-5">
                <span class="font-semibold text-slate-800">Total</span>
                <strong class="text-xl text-[#1b4965]">{{ $order->currency }} {{ number_format($order->total_minor / 100, 2) }}</strong>
            </div>
        </section>

        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="text-lg font-semibold text-[#1b4965]">Payment</h2>
            @forelse($order->payments as $payment)
                <div class="mt-4 flex flex-wrap justify-between gap-4">
                    <div>
                        <p class="text-sm font-medium text-slate-800">{{ ucfirst($payment->gateway) }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ str($payment->status->value)->replace('_', ' ')->headline() }}</p>
                    </div>
                    <p class="text-sm font-semibold text-[#1b4965]">{{ $payment->currency }} {{ number_format($payment->amount_minor / 100, 2) }}</p>
                </div>
            @empty
                <p class="mt-3 text-sm text-slate-500">No payment attempt recorded.</p>
            @endforelse
        </section>
    </div>
</x-layouts::app>
