<x-layouts::app :title="'Customer Management'">
    <div class="mx-auto w-full max-w-[1600px] space-y-8">

        {{-- Page heading --}}
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2">
                    <span class="size-2 rounded-full bg-pacific-blue"></span>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-text-secondary">
                        Management
                    </p>
                </div>

                <h1 class="text-2xl font-semibold tracking-tight text-yale-blue sm:text-3xl">
                    Customer Management
                </h1>

                <p class="mt-2 max-w-2xl text-sm leading-6 text-text-secondary sm:text-base">
                    View customer accounts, monitor verification, and manage account access.
                </p>
            </div>

            <div class="flex items-center gap-2 self-start rounded-control border border-border-subtle bg-white px-3 py-2 sm:self-auto">
                <flux:icon name="calendar-days" class="size-4 text-pacific-blue" />
                <span class="text-sm font-medium text-text-secondary">
                    {{ now()->format('D, M j, Y') }}
                </span>
            </div>
        </section>

        {{-- Customer statistics --}}
        <section class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
            @php
                $summaryCards = [
                    [
                        'label' => 'Total customers',
                        'value' => $statistics['total'],
                        'icon' => 'users',
                        'iconBg' => 'bg-frozen-water/50',
                    ],
                    [
                        'label' => 'Active accounts',
                        'value' => $statistics['active'],
                        'icon' => 'shield-check',
                        'iconBg' => 'bg-emerald-200',
                    ],
                    [
                        'label' => 'Suspended accounts',
                        'value' => $statistics['suspended'],
                        'icon' => 'shield-exclamation',
                        'iconBg' => 'bg-rose-200',
                    ],
                    [
                        'label' => 'Pending verification',
                        'value' => $statistics['unverified'],
                        'icon' => 'envelope',
                        'iconBg' => 'bg-amber-100',
                    ],
                ];
            @endphp

            @foreach ($summaryCards as $card)
                <article class="rounded-2xl border border-border-subtle bg-white p-5 shadow-card transition duration-200 hover:-translate-y-0.5 hover:shadow-dropdown sm:p-6">
                    <div class="flex items-center gap-4">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl {{ $card['iconBg'] }} text-yale-blue">
                            <flux:icon :name="$card['icon']" class="size-5" />
                        </span>

                        <div class="min-w-0">
                            <p class="text-sm font-medium text-text-secondary">
                                {{ $card['label'] }}
                            </p>
                            <p class="mt-1 text-2xl font-semibold tracking-tight text-yale-blue">
                                {{ number_format($card['value']) }}
                            </p>
                        </div>
                    </div>
                </article>
            @endforeach
        </section>

        {{-- Customers table and filters --}}
        <section class="overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-card">

            <div class="border-b border-border-subtle p-5 sm:p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-text-primary">
                            Customer accounts
                        </h2>
                        <p class="mt-1 text-sm text-text-secondary">
                            Search customers and filter by verification or account status.
                        </p>
                    </div>

                    <p class="text-sm text-text-secondary">
                        {{ number_format($customers->total()) }}
                        {{ \Illuminate\Support\Str::plural('customer', $customers->total()) }}
                        found
                    </p>
                </div>

                {{-- Filters --}}
                <form
                    method="GET"
                    action="{{ route('admin.customers.index') }}"
                    class="mt-5 grid grid-cols-1 items-center gap-3 sm:grid-cols-2 xl:grid-cols-10"
                >
                    <div class="relative sm:col-span-2 xl:col-span-4">
                        <label for="search" class="sr-only">
                            Search customers
                        </label>

                        <flux:icon
                            name="magnifying-glass"
                            class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-text-muted"
                        />

                        <input
                            id="search"
                            type="search"
                            name="search"
                            value="{{ $filters['search'] ?? '' }}"
                            placeholder="Search by name or email..."
                            class="w-full rounded-xl border border-border-subtle bg-white py-2.5 pl-10 pr-3 text-sm text-text-primary outline-none transition placeholder:text-text-muted focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                        />
                    </div>

                    <div class="xl:col-span-2">
                        <label for="verification" class="sr-only">
                            Filter by email verification
                        </label>

                        <select
                            id="verification"
                            name="verification"
                            class="w-full rounded-xl border border-border-subtle bg-white px-3 py-2.5 text-sm text-text-primary outline-none focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                        >
                            <option value="">All verification statuses</option>
                            <option value="verified" @selected(($filters['verification'] ?? '') === 'verified')>
                                Verified
                            </option>
                            <option value="pending" @selected(($filters['verification'] ?? '') === 'pending')>
                                Pending verification
                            </option>
                        </select>
                    </div>

                    <div class="xl:col-span-2">
                        <label for="status" class="sr-only">
                            Filter by account status
                        </label>

                        <select
                            id="status"
                            name="status"
                            class="w-full rounded-xl border border-border-subtle bg-white px-3 py-2.5 text-sm text-text-primary outline-none focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                        >
                            <option value="">All account statuses</option>
                            <option value="active" @selected(($filters['status'] ?? '') === 'active')>
                                Active
                            </option>
                            <option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>
                                Suspended
                            </option>
                        </select>
                    </div>

                    <a
                        href="{{ route('admin.customers.index') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-frozen-water border border-yale-blue px-3 py-2.5 text-sm font-medium text-text-secondary transition hover:bg-surface-muted"
                    >
                        <flux:icon name="arrow-path-rounded-square" class="size-4" />
                        Reset filters
                    </a>

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-yale-blue px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-pacific-blue focus:outline-none focus:ring-2 focus:ring-pacific-blue focus:ring-offset-2"
                    >
                        <flux:icon name="adjustments-horizontal" class="size-4" />
                        Apply filters
                    </button>

                    <!-- <div class="flex flex-col gap-3 sm:flex-row md:col-span-2 xl:col-span-4 xl:justify-end">
                    </div> -->
                </form>
            </div>

            {{-- Responsive customer table --}}
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="bg-[#f7fafc] text-xs uppercase tracking-wider text-text-secondary">
                        <tr>
                            <th class="px-6 py-4 font-semibold">Customer</th>
                            <th class="px-6 py-4 font-semibold">Verification</th>
                            <th class="px-6 py-4 font-semibold">Account status</th>
                            <th class="px-6 py-4 font-semibold">Registered</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-border-subtle">
                        @forelse ($customers as $customer)
                            <tr class="transition hover:bg-[#f9fbfd]">

                                {{-- Customer identity --}}
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-frozen-water text-sm font-semibold text-yale-blue ring-1 ring-pacific-200">
                                            {{ $customer->initials() }}
                                        </span>

                                        <div class="min-w-0">
                                            <a
                                                href="{{ route('admin.customers.show', $customer) }}"
                                                class="truncate font-semibold text-yale-blue transition hover:text-pacific-blue hover:underline"
                                            >
                                                {{ $customer->name }}
                                            </a>
                                            <p class="mt-1 break-all text-xs text-text-secondary">
                                                {{ $customer->email }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                {{-- Email verification --}}
                                <td class="px-6 py-4">
                                    @if ($customer->email_verified_at)
                                        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">
                                            <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                            Verified
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-2 rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700">
                                            <span class="size-1.5 rounded-full bg-amber-500"></span>
                                            Pending
                                        </span>
                                    @endif
                                </td>

                                {{-- Account status --}}
                                <td class="px-6 py-4">
                                    @if ($customer->account_status === 'active')
                                        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                                            <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                            Active
                                        </span>
                                    @elseif ($customer->account_status === 'suspended')
                                        <span class="inline-flex items-center gap-2 rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700">
                                            <span class="size-1.5 rounded-full bg-rose-500"></span>
                                            Suspended
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">
                                            {{ \Illuminate\Support\Str::headline($customer->account_status ?? 'unknown') }}
                                        </span>
                                    @endif
                                </td>

                                {{-- Registration date --}}
                                <td class="whitespace-nowrap px-6 py-4 text-text-secondary">
                                    <p class="font-medium text-text-primary">
                                        {{ $customer->created_at?->format('M d, Y') ?? '—' }}
                                    </p>
                                    <p class="mt-1 text-xs">
                                        {{ $customer->created_at?->format('h:i A') ?? '' }}
                                    </p>
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-16 text-center">
                                    <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-surface-muted text-text-secondary">
                                        <flux:icon name="users" class="size-6" />
                                    </span>

                                    <p class="mt-4 font-semibold text-text-primary">
                                        No customers found
                                    </p>

                                    <p class="mt-1 text-sm text-text-secondary">
                                        Try adjusting your search or filters.
                                    </p>

                                    @if (request()->hasAny(['search', 'verification', 'status']))
                                        <a
                                            href="{{ route('admin.customers.index') }}"
                                            class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-pacific-blue hover:underline"
                                        >
                                            Clear all filters
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if ($customers->hasPages() || $customers->total() > 0)
                <div class="flex flex-col gap-4 border-t border-border-subtle px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p class="text-sm text-text-secondary">
                        Showing
                        <span class="font-semibold text-text-primary">{{ $customers->firstItem() ?? 0 }}</span>
                        to
                        <span class="font-semibold text-text-primary">{{ $customers->lastItem() ?? 0 }}</span>
                        of
                        <span class="font-semibold text-text-primary">{{ $customers->total() }}</span>
                        customers
                    </p>

                    <div>
                        {{ $customers->links() }}
                    </div>
                </div>
            @endif

        </section>

    </div>
</x-layouts::app>
