<x-layouts::app :title="'User Management'">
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
                    User Management
                </h1>

                <p class="mt-2 max-w-2xl text-sm leading-6 text-text-secondary sm:text-base">
                    Manage customer accounts, staff access and platform users from one place.
                </p>
            </div>

            <div class="flex flex-col gap-3 self-start sm:flex-row sm:items-center sm:self-auto">
                @can('users.manage')
                    <a
                        href="{{ route('admin.users.create') }}"
                        wire:navigate
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-yale-blue px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-pacific-blue focus:outline-none focus:ring-2 focus:ring-pacific-blue focus:ring-offset-2"
                    >
                        <flux:icon name="user-plus" class="size-4" />
                        Add User
                    </a>
                @endcan

                <div class="flex items-center gap-2 rounded-control border border-border-subtle bg-white px-3 py-2">
                    <flux:icon name="calendar-days" class="size-4 text-pacific-blue" />
                    <span class="whitespace-nowrap text-sm font-medium text-text-secondary">
                        {{ now()->format('D, M j, Y') }}
                    </span>
                </div>
            </div>
        </section>

        @if (session('success'))
            <div
                role="status"
                class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm text-emerald-800"
            >
                <flux:icon name="check-circle" class="mt-0.5 size-5 shrink-0 text-emerald-600" />

                <p>{{ session('success') }}</p>
            </div>
        @endif

        {{-- Summary cards --}}
        <section class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
            @php
                $summaryCards = [
                    [
                        'label' => 'Total users',
                        'value' => $statistics['total'],
                        'icon' => 'users',
                        'iconBg' => 'bg-frozen-water/50',
                    ],
                    [
                        'label' => 'Customers',
                        'value' => $statistics['customers'],
                        'icon' => 'user',
                        'iconBg' => 'bg-sky-400',
                    ],
                    [
                        'label' => 'Staff members',
                        'value' => $statistics['staff'],
                        'icon' => 'shield-check',
                        'iconBg' => 'bg-indigo-100',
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

        {{-- User management workspace --}}
        <section class="grid grid-cols-1 items-start gap-6 xl:grid-cols-4">
            <div class="min-w-0 xl:col-span-3">

                {{-- Users table and filters --}}
                <section class="overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-card">

                    <div class="border-b border-border-subtle p-5 sm:p-6">
                        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                            <div>
                                <h2 class="text-lg font-semibold text-text-primary">
                                    Platform users
                                </h2>
                                <p class="mt-1 text-sm text-text-secondary">
                                    Search accounts and filter by role or email verification.
                                </p>
                            </div>

                            <p class="text-sm text-text-secondary">
                                {{ $users->total() }} {{ \Illuminate\Support\Str::plural('user', $users->total()) }} found
                            </p>
                        </div>
                        
                        <form
                            method="GET"
                            action="{{ route('admin.users.index') }}"
                            class="mt-5 grid grid-cols-1 items-center gap-3 sm:grid-cols-2 xl:grid-cols-12"
                        >
                            <div class="relative sm:col-span-2 xl:col-span-4">
                                <label for="search" class="sr-only">Search users</label>

                                <flux:icon
                                    name="magnifying-glass"
                                    class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-text-muted"
                                />

                                <input
                                    id="search"
                                    type="search"
                                    name="search"
                                    value="{{ $filters['search'] ?? '' }}"
                                    placeholder="Search name or email..."
                                    class="w-full min-w-0 rounded-xl border border-border-subtle bg-white py-2.5 pl-10 pr-3 text-sm text-text-primary outline-none transition placeholder:text-text-muted focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                                />
                            </div>

                            <div class="xl:col-span-2">
                                <label for="role" class="sr-only">Filter by role</label>

                                <select
                                    id="role"
                                    name="role"
                                    class="w-full min-w-0 rounded-xl border border-border-subtle bg-white px-3 py-2.5 text-sm text-text-primary outline-none focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                                >
                                    <option value="">All roles</option>

                                    @foreach ($roles as $value => $label)
                                        <option
                                            value="{{ $value }}"
                                            @selected(($filters['role'] ?? '') === $value)
                                        >
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="xl:col-span-2">
                                <label for="verification" class="sr-only">Filter by verification</label>

                                <select
                                    id="verification"
                                    name="verification"
                                    class="w-full min-w-0 rounded-xl border border-border-subtle bg-white px-3 py-2.5 text-sm text-text-primary outline-none focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                                >
                                    <option value="">All verification</option>
                                    <option
                                        value="verified"
                                        @selected(($filters['verification'] ?? '') === 'verified')
                                    >
                                        Verified
                                    </option>
                                    <option
                                        value="pending"
                                        @selected(($filters['verification'] ?? '') === 'pending')
                                    >
                                        Pending
                                    </option>
                                </select>
                            </div>

                            <a
                                href="{{ route('admin.users.index') }}"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-frozen-water border border-yale-blue px-3 py-2.5 text-sm font-medium text-text-secondary transition hover:bg-surface-muted xl:col-span-2"
                            >
                                <flux:icon name="arrow-path-rounded-square" class="size-4 shrink-0" />
                                Reset
                            </a>

                            <button
                                type="submit"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-yale-blue px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-pacific-blue focus:outline-none focus:ring-2 focus:ring-pacific-blue focus:ring-offset-2 xl:col-span-2"
                            >
                                <flux:icon name="adjustments-horizontal" class="size-4 shrink-0" />
                                Apply
                            </button>
                        </form>
                    </div>

                    {{-- Responsive table --}}
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[850px] text-left text-sm">
                            <thead class="bg-[#f7fafc] text-xs uppercase tracking-wider text-text-secondary">
                                <tr>
                                    <th class="px-6 py-4 font-semibold">User</th>
                                    <th class="px-6 py-4 font-semibold">Role</th>
                                    <th class="px-6 py-4 font-semibold">Verification</th>
                                    <th class="px-6 py-4 font-semibold">Joined</th>
                                    <th class="px-6 py-4 text-right font-semibold">Actions</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-border-subtle">
                                @forelse ($users as $user)
                                    @php
                                        $role = $user->roles->first()?->name;

                                        $roleLabels = [
                                            'super-admin' => 'Super Admin',
                                            'admin' => 'Admin',
                                            'support-staff' => 'Support Staff',
                                            'customer' => 'Customer',
                                        ];

                                        $roleStyles = [
                                            'super-admin' => 'bg-violet-50 text-violet-700 ring-violet-200',
                                            'admin' => 'bg-sky-50 text-sky-700 ring-sky-500',
                                            'support-staff' => 'bg-amber-50 text-amber-700 ring-amber-200',
                                            'customer' => 'bg-teal-50 text-teal-700 ring-teal-200',
                                        ];
                                    @endphp

                                    <tr class="transition hover:bg-[#f9fbfd]">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <span class="flex size-10 shrink-0 items-center justify-center rounded-full {{ $roleStyles[$role] ?? 'bg-frozen-water text-slate-700 ring-slate-200' }} text-sm font-semibold ring-1 ring-pacific-200">
                                                    {{ $user->initials() }}
                                                </span>

                                                <div class="min-w-0">
                                                    <p class="truncate font-semibold text-text-primary">
                                                        {{ $user->name }}
                                                    </p>
                                                    <p class="mt-1 break-all text-xs text-text-secondary">
                                                        {{ $user->email }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="px-6 py-4">
                                            @if ($role)
                                                <span class="inline-flex whitespace-nowrap items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 {{ $roleStyles[$role] ?? 'bg-slate-50 text-slate-700 ring-slate-200' }}">
                                                    {{ $roleLabels[$role] ?? \Illuminate\Support\Str::headline($role) }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-700 ring-1 ring-red-200">
                                                    Unassigned
                                                </span>
                                            @endif
                                        </td>

                                        <td class="px-6 py-4">
                                            @if ($user->email_verified_at)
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

                                        <td class="whitespace-nowrap px-6 py-4 text-text-secondary">
                                            <p class="font-medium text-text-primary">
                                                {{ $user->created_at?->format('M d, Y') ?? '—' }}
                                            </p>
                                            <p class="mt-1 text-xs">
                                                {{ $user->created_at?->format('h:i A') ?? '' }}
                                            </p>
                                        </td>

                                        <td class="px-6 py-4">
                                            @php
                                                $actor = auth()->user();

                                                $canManageUser = ! $actor->is($user)
                                                    && ! $user->hasRole('super-admin')
                                                    && (
                                                        $actor->hasRole('super-admin')
                                                        || ! $user->hasRole('admin')
                                                    )
                                                    && $actor->can('users.manage');
                                            @endphp

                                            @if ($canManageUser)
                                                <div class="flex items-center justify-end gap-2">
                                                    <a
                                                        href="{{ route('admin.users.show', $user) }}"
                                                        wire:navigate
                                                        aria-label="View {{ $user->name }}"
                                                        title="View user"
                                                        class="inline-flex size-9 items-center justify-center rounded-lg border border-border-subtle text-text-secondary transition hover:border-pacific-200 hover:bg-frozen-water/40 hover:text-yale-blue"
                                                    >
                                                        <flux:icon name="eye" class="size-4" />
                                                    </a>

                                                    <a
                                                        href="{{ route('admin.users.edit', $user) }}"
                                                        wire:navigate
                                                        aria-label="Edit {{ $user->name }}"
                                                        title="Edit user"
                                                        class="inline-flex size-9 items-center justify-center rounded-lg border border-border-subtle text-text-secondary transition hover:border-pacific-200 hover:bg-frozen-water/40 hover:text-yale-blue"
                                                    >
                                                        <flux:icon name="pencil" class="size-4" />
                                                    </a>
                                                </div>
                                            @else
                                                <div class="text-right text-xs text-text-muted">
                                                    Restricted
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-16 text-center">
                                            <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-surface-muted text-text-secondary">
                                                <flux:icon name="users" class="size-6" />
                                            </span>
                                            <p class="mt-4 font-semibold text-text-primary">
                                                No users found
                                            </p>
                                            <p class="mt-1 text-sm text-text-secondary">
                                                Try adjusting your search or filters.
                                            </p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    @if ($users->hasPages() || $users->total() > 0)
                        <div class="flex flex-col gap-4 border-t border-border-subtle px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <p class="text-sm text-text-secondary">
                                Showing
                                <span class="font-semibold text-text-primary">{{ $users->firstItem() ?? 0 }}</span>
                                to
                                <span class="font-semibold text-text-primary">{{ $users->lastItem() ?? 0 }}</span>
                                of
                                <span class="font-semibold text-text-primary">{{ $users->total() }}</span>
                                users
                            </p>

                            <div>
                                {{ $users->links() }}
                            </div>
                        </div>
                    @endif

                </section>
            
            </div>

            {{-- Right-side information cards --}}
            <aside class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-1">

                {{-- User roles --}}
                <section class="overflow-hidden rounded-2xl border border-border-subtle bg-white p-5 shadow-card sm:p-6">
                    <div class="mb-5">
                        <h2 class="text-base font-semibold text-yale-blue">
                            User Roles
                        </h2>
                        <p class="mt-1 text-sm text-text-secondary">
                            Accounts grouped by assigned role.
                        </p>
                    </div>

                    @php
                        $roleSummary = [
                            [
                                'label' => 'Super Admin',
                                'count' => $statistics['super_admins'],
                                'icon' => 'shield-check',
                                'style' => 'bg-violet-50 text-violet-700',
                            ],
                            [
                                'label' => 'Admin',
                                'count' => $statistics['admins'],
                                'icon' => 'user-circle',
                                'style' => 'bg-sky-50 text-sky-700',
                            ],
                            [
                                'label' => 'Support Staff',
                                'count' => $statistics['support_staff'],
                                'icon' => 'phone-arrow-up-right',
                                'style' => 'bg-amber-50 text-amber-700',
                            ],
                            [
                                'label' => 'Customer',
                                'count' => $statistics['customers'],
                                'icon' => 'users',
                                'style' => 'bg-teal-50 text-teal-700',
                            ],
                        ];
                    @endphp

                    <div class="divide-y divide-border-subtle">
                        @foreach ($roleSummary as $item)
                            <div class="flex items-center gap-2 py-2 first:pt-0 last:pb-0">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $item['style'] }}">
                                    <flux:icon :name="$item['icon']" class="size-5" />
                                </span>

                                <span class="min-w-0 flex-1 text-xs font-medium text-text-primary">
                                    {{ $item['label'] }}
                                </span>

                                <span class="text-xs font-semibold tabular-nums text-yale-blue">
                                    {{ number_format($item['count']) }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- Security card --}}
                <section class="rounded-2xl border border-sky-200 bg-gradient-to-br from-sky-50 to-white p-5 sm:p-6">
                    <div class="flex items-start gap-3">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl border border-sky-100 bg-white text-sky-700 shadow-sm">
                            <flux:icon name="shield-check" class="size-5" />
                        </span>

                        <div class="min-w-0">
                            <h2 class="text-sm font-semibold text-sky-800">
                                Security First
                            </h2>

                            <p class="mt-2 text-sm leading-6 text-text-secondary">
                                Role-based permissions help keep sensitive platform areas accessible only to authorized accounts.
                            </p>
                        </div>
                    </div>
                </section>

                {{-- Help card --}}
                <section class="rounded-2xl border border-border-subtle bg-white p-5 shadow-card sm:p-6">
                    <div class="flex items-start gap-3">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                            <flux:icon name="lifebuoy" class="size-5" />
                        </span>

                        <div class="min-w-0">
                            <h2 class="text-sm font-semibold text-text-primary">
                                Need Help?
                            </h2>

                            <p class="mt-2 text-sm leading-6 text-text-secondary">
                                Review a user's assigned role and verification status before making account-management decisions.
                            </p>
                        </div>
                    </div>
                </section>

            </aside>
        </section>
    </div>
</x-layouts::app>