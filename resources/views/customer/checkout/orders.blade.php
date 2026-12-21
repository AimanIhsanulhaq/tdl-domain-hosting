<x-layouts::app :title="__('Orders')">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-semibold tracking-tight text-slate-950">Your orders</h1>
                <p class="mt-2 text-sm text-slate-500">Review your order and payment status.</p>
            </div>
            <a href="{{ route('customer.cart.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-[#1b4965]">Shopping cart</a>
        </div>
        <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white">
            @forelse($orders as $order)
                <a href="{{ route('customer.orders.show', $order->uuid) }}" class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 p-5 last:border-0 hover:bg-slate-50">
                    <div>
                        <p class="break-all text-sm font-semibold text-[#1b4965]">{{ $order->order_number }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $order->created_at->format('d M Y, H:i') }} · {{ ucfirst($order->environment->value) }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-semibold text-slate-900">{{ $order->currency }} {{ number_format($order->total_minor / 100, 2) }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ str($order->status->value)->replace('_', ' ')->headline() }}</p>
                    </div>
                </a>
            @empty
                <p class="p-8 text-center text-sm text-slate-500">You have no orders yet.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $orders->links() }}</div>
    </div>
</x-layouts::app>
