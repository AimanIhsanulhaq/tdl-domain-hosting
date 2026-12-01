
<x-layouts::app :title="'User Details'">
    <div class="mx-auto w-full max-w-5xl space-y-8">

        <section>
            <a href="{{ route('admin.users.index') }}" wire:navigate
                class="inline-flex items-center gap-2 text-sm font-medium text-text-secondary transition hover:text-yale-blue">
                <flux:icon name="arrow-left" class="size-4" />
                Back to User Management
            </a>

            <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-4">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl border border-pacific-200 bg-frozen-water/50 text-yale-blue">
                        <flux:icon name="user-circle" class="size-6" />
                    </span>

                    <div>
                        <p class="mb-2 text-xs font-semibold uppercase tracking-[0.16em] text-text-secondary">
                            User Management
                        </p>
                        <h1 class="text-2xl font-semibold tracking-tight text-yale-blue sm:text-3xl">
                            User Details
                        </h1>
                        <p class="mt-2 text-sm leading-6 text-text-secondary">
                            Review account information and access details.
                        </p>
                    </div>
                </div>

                <a href="{{ route('admin.users.edit', $user) }}" wire:navigate
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-yale-blue px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-pacific-blue">
                    <flux:icon name="pencil" class="size-4" />
                    Edit User
                </a>
            </div>
        </section>

        @if (session('success'))
            <div role="status" class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm text-emerald-800">
                <flux:icon name="check-circle" class="size-5 shrink-0" />
                <p>{{ session('success') }}</p>
            </div>
        @endif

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
                'admin' => 'bg-sky-50 text-sky-700 ring-sky-200',
                'support-staff' => 'bg-amber-50 text-amber-700 ring-amber-200',
                'customer' => 'bg-teal-50 text-teal-700 ring-teal-200',
            ];
        @endphp

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">

            <section class="overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-card lg:col-span-2">
                <div class="border-b border-border-subtle p-5 sm:p-7">
                    <div class="flex items-center gap-4">
                        <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-frozen-water text-lg font-semibold text-yale-blue ring-1 ring-pacific-200">
                            {{ $user->initials() }}
                        </span>
                        <div class="min-w-0">
                            <h2 class="break-words text-lg font-semibold text-text-primary">
                                {{ $user->name }}
                            </h2>
                            <p class="mt-1 break-all text-sm text-text-secondary">
                                {{ $user->email }}
                            </p>
                            <span class="mt-3 inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 {{ $roleStyles[$role] ?? 'bg-slate-50 text-slate-700 ring-slate-200' }}">
                                {{ $roleLabels[$role] ?? 'Unassigned' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="space-y-0 px-5 sm:px-7">
                    <div class="grid gap-1 border-b border-border-subtle py-5 sm:grid-cols-2 sm:gap-5">
                        <p class="text-sm text-text-secondary">Full name</p>
                        <p class="break-words text-sm font-medium text-text-primary">{{ $user->name }}</p>
                    </div>

                    <div class="grid gap-1 border-b border-border-subtle py-5 sm:grid-cols-2 sm:gap-5">
                        <p class="text-sm text-text-secondary">Email address</p>
                        <p class="break-all text-sm font-medium text-text-primary">{{ $user->email }}</p>
                    </div>

                    <div class="grid gap-1 border-b border-border-subtle py-5 sm:grid-cols-2 sm:gap-5">
                        <p class="text-sm text-text-secondary">Assigned role</p>
                        <p class="text-sm font-medium text-text-primary">{{ $roleLabels[$role] ?? 'Unassigned' }}</p>
                    </div>

                    <div class="grid gap-1 border-b border-border-subtle py-5 sm:grid-cols-2 sm:gap-5">
                        <p class="text-sm text-text-secondary">Email verification</p>
                        <div>
                            @if ($user->email_verified_at)
                                <span class="inline-flex items-center gap-2 text-sm font-medium text-emerald-700">
                                    <span class="size-2 rounded-full bg-emerald-500"></span>
                                    Verified
                                </span>
                                <p class="mt-1 text-xs text-text-secondary">
                                    {{ $user->email_verified_at->format('M d, Y h:i A') }}
                                </p>
                            @else
                                <span class="inline-flex items-center gap-2 text-sm font-medium text-amber-700">
                                    <span class="size-2 rounded-full bg-amber-500"></span>
                                    Pending verification
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="grid gap-1 py-5 sm:grid-cols-2 sm:gap-5">
                        <p class="text-sm text-text-secondary">Account created</p>
                        <p class="text-sm font-medium text-text-primary">
                            {{ $user->created_at?->format('M d, Y h:i A') ?? '—' }}
                        </p>
                    </div>
                </div>

                <div class="border-t border-border-subtle bg-[#f7fafc] px-5 py-4 sm:px-7">
                    <p class="text-xs leading-5 text-text-secondary">
                        Sensitive authentication details are intentionally not displayed.
                    </p>
                </div>
            </section>

            <aside class="space-y-5">
                <section class="rounded-2xl border border-sky-200 bg-gradient-to-br from-sky-50 to-white p-5 sm:p-6">
                    <span class="flex size-11 items-center justify-center rounded-xl border border-sky-100 bg-white text-sky-700 shadow-sm">
                        <flux:icon name="shield-check" class="size-5" />
                    </span>
                    <h2 class="mt-4 text-sm font-semibold text-sky-800">Account access</h2>
                    <p class="mt-2 text-sm leading-6 text-text-secondary">
                        The assigned role determines the areas and actions available to this account.
                    </p>
                </section>

                <section class="rounded-2xl border border-border-subtle bg-white p-5 shadow-card sm:p-6">
                    <h2 class="text-sm font-semibold text-text-primary">Account status</h2>
                    <div class="mt-4 flex items-center gap-3">
                        <span class="flex size-10 items-center justify-center rounded-xl {{ $user->email_verified_at ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                            <flux:icon name="{{ $user->email_verified_at ? 'check-circle' : 'clock' }}" class="size-5" />
                        </span>
                        <div>
                            <p class="text-sm font-medium text-text-primary">
                                {{ $user->email_verified_at ? 'Email verified' : 'Verification pending' }}
                            </p>
                            <p class="mt-1 text-xs text-text-secondary">
                                {{ $user->email_verified_at ? 'Email confirmation completed' : 'Email confirmation not completed' }}
                            </p>
                        </div>
                    </div>
                </section>
            </aside>
        </div>
    </div>
</x-layouts::app>
