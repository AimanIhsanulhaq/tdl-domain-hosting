@if(session('payment_verification_message') &&
    ! session('payment_verification_success'))
    <div role="status" class="mt-5 rounded-xl border p-4 text-sm leading-6 {{ session('payment_verification_success') ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-900' }}">
        {{ session('payment_verification_message') }}
    </div>
@endif

@if($order->environment === \App\Enums\CommerceEnvironment::Sandbox
    && $order->status === \App\Enums\OrderStatus::PaymentProcessing)
    @can('payments.view-own')
        <form method="POST" action="{{ route('customer.orders.verify-payment', $order->uuid) }}" class="mt-4">
            @csrf
            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#1b4965] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#163d55] focus-visible:ring-2 focus-visible:ring-[#62b6cb] focus-visible:ring-offset-2">
                Check payment status
            </button>
            <p class="mt-2 text-xs text-slate-500">This checks your existing payment; it does not charge you again.</p>
        </form>
    @endcan
@elseif($order->environment === \App\Enums\CommerceEnvironment::Sandbox
    && $order->status === \App\Enums\OrderStatus::Paid)
    <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
        Payment verified. This is a sandbox order; no live registration will occur.
    </div>
@endif
