<x-layouts::app :title="__('Dashboard')">
    @php
        $user = auth()->user();

        $isSuperAdmin = $user->hasRole('super-admin');
        $isAdmin = $user->hasRole('admin');
        $isSupport = $user->hasRole('support-staff');
        $isCustomer = $user->hasRole('customer');

        $welcomeTitle = match (true) {
            $isSuperAdmin => 'Platform overview',
            $isAdmin => 'Administration overview',
            $isSupport => 'Support workspace',
            $isCustomer => 'Your services at a glance',
            default => 'Your workspace',
        };

        $welcomeDescription = match (true) {
            $isSuperAdmin => 'Manage your platform operations, access controls and services from one place.',
            $isAdmin => 'Monitor platform operations and manage the areas assigned to your role.',
            $isSupport => 'Your workspace for customer assistance and support operations.',
            $isCustomer => 'Manage your domains, hosting services, orders and account from one place.',
            default => 'Welcome to your Tech Digital Labs workspace.',
        };
    @endphp

    <div class="mx-auto w-full max-w-[1600px] space-y-7">

        {{-- Page heading --}}
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2">
                    <span class="size-2 rounded-full bg-pacific-blue"></span>

                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-text-secondary">
                        Tech Digital Labs
                    </p>
                </div>

                <h1 class="text-2xl font-semibold tracking-tight text-yale-blue sm:text-3xl">
                    {{ $welcomeTitle }}
                </h1>

                <p class="mt-2 max-w-2xl text-sm leading-6 text-text-secondary sm:text-base">
                    {{ $welcomeDescription }}
                </p>
            </div>

            <div class="flex items-center gap-2 self-start rounded-control border border-border-subtle bg-white px-3 py-2 sm:self-auto">
                <flux:icon name="calendar-days" class="size-4 text-pacific-blue" />

                <span class="text-sm font-medium text-text-secondary">
                    {{ now()->format('D, M j, Y') }}
                </span>
            </div>
        </section>

        {{-- Welcome banner --}}
        <section class="relative overflow-hidden rounded-2xl border border-pacific-200 bg-white p-5 shadow-card sm:p-7">
            <div class="pointer-events-none absolute -right-10 -top-16 size-56 rounded-full bg-frozen-water/40 blur-3xl"></div>
            <div class="pointer-events-none absolute right-24 top-12 size-32 rounded-full bg-pale-sky/50 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-pacific-200 bg-frozen-water/30 px-3 py-1 text-xs font-semibold text-yale-blue">
                        <flux:icon name="sparkles" class="size-3.5" />
                        Your workspace
                    </span>

                    <h2 class="mt-4 text-xl font-semibold tracking-tight text-yale-blue sm:text-2xl">
                        Welcome back, {{ $user->name }}.
                    </h2>

                    <p class="mt-2 text-sm leading-6 text-text-secondary">
                        Your dashboard foundation is ready. We're building your domain and hosting management tools in carefully tested stages.
                    </p>
                </div>

                <div class="flex size-16 shrink-0 items-center justify-center rounded-2xl border border-pacific-200 bg-frozen-water/30 text-yale-blue sm:size-20">
                    <flux:icon name="squares-2x2" class="size-8 sm:size-9" />
                </div>
            </div>
        </section>

        {{-- Overview cards --}}
        <section>
            <div class="mb-4">
                <h2 class="text-base font-semibold text-text-primary">
                    Workspace overview
                </h2>

                <p class="mt-1 text-sm text-text-secondary">
                    Service metrics will appear here as each module is connected.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

                @if ($isSuperAdmin || $isAdmin)
                    {{-- Administration cards --}}
                    <article class="rounded-card border border-border-subtle bg-white p-5 shadow-card transition duration-200 hover:-translate-y-0.5 hover:shadow-dropdown">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium text-text-secondary">
                                    Customer accounts
                                </p>
                                <p class="mt-3 text-xl font-semibold text-yale-blue">
                                    Not connected
                                </p>
                            </div>

                            <span class="flex size-11 items-center justify-center rounded-xl bg-frozen-water/40 text-yale-blue">
                                <flux:icon name="users" class="size-5" />
                            </span>
                        </div>

                        <p class="mt-4 text-xs leading-5 text-text-muted">
                            Customer statistics will appear after User Management is implemented.
                        </p>
                    </article>

                    <article class="rounded-card border border-border-subtle bg-white p-5 shadow-card transition duration-200 hover:-translate-y-0.5 hover:shadow-dropdown">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium text-text-secondary">
                                    Registered domains
                                </p>
                                <p class="mt-3 text-xl font-semibold text-yale-blue">
                                    Not connected
                                </p>
                            </div>

                            <span class="flex size-11 items-center justify-center rounded-xl bg-sky-200/60 text-yale-blue">
                                <flux:icon name="globe-alt" class="size-5" />
                            </span>
                        </div>

                        <p class="mt-4 text-xs leading-5 text-text-muted">
                            Domain counts will be based on verified registrar records.
                        </p>
                    </article>

                    <article class="rounded-card border border-border-subtle bg-white p-5 shadow-card transition duration-200 hover:-translate-y-0.5 hover:shadow-dropdown">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium text-text-secondary">
                                    Hosting services
                                </p>
                                <p class="mt-3 text-xl font-semibold text-yale-blue">
                                    Not connected
                                </p>
                            </div>

                            <span class="flex size-11 items-center justify-center rounded-xl bg-pacific-100 text-yale-blue">
                                <flux:icon name="server" class="size-5" />
                            </span>
                        </div>

                        <p class="mt-4 text-xs leading-5 text-text-muted">
                            Hosting metrics will be available after the provider is integrated.
                        </p>
                    </article>

                    <article class="rounded-card border border-border-subtle bg-white p-5 shadow-card transition duration-200 hover:-translate-y-0.5 hover:shadow-dropdown">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium text-text-secondary">
                                    Pending operations
                                </p>
                                <p class="mt-3 text-xl font-semibold text-yale-blue">
                                    Not connected
                                </p>
                            </div>

                            <span class="flex size-11 items-center justify-center rounded-xl bg-pale-sky text-yale-blue">
                                <flux:icon name="clipboard" class="size-5" />
                            </span>
                        </div>

                        <p class="mt-4 text-xs leading-5 text-text-muted">
                            Orders and operational queues will be connected in a later phase.
                        </p>
                    </article>

                @elseif ($isSupport)
                    {{-- Support cards --}}
                    <article class="rounded-card border border-border-subtle bg-white p-5 shadow-card">
                        <span class="flex size-11 items-center justify-center rounded-xl bg-frozen-water/40 text-yale-blue">
                            <flux:icon name="question-mark-circle" class="size-5" />
                        </span>

                        <p class="mt-4 text-sm font-medium text-text-secondary">
                            Support tickets
                        </p>

                        <p class="mt-2 text-lg font-semibold text-yale-blue">
                            Not connected
                        </p>

                        <p class="mt-2 text-xs leading-5 text-text-muted">
                            Ticket information will appear when the support module is ready.
                        </p>
                    </article>

                    <article class="rounded-card border border-border-subtle bg-white p-5 shadow-card">
                        <span class="flex size-11 items-center justify-center rounded-xl bg-sky-200/60 text-yale-blue">
                            <flux:icon name="users" class="size-5" />
                        </span>

                        <p class="mt-4 text-sm font-medium text-text-secondary">
                            Customer assistance
                        </p>

                        <p class="mt-2 text-lg font-semibold text-yale-blue">
                            Not connected
                        </p>

                        <p class="mt-2 text-xs leading-5 text-text-muted">
                            Authorized customer information will be available here.
                        </p>
                    </article>
                @elseif ($isCustomer)
                    {{-- Customer cards --}}
                    <article class="rounded-card border border-border-subtle bg-white p-5 shadow-card">
                        <span class="flex size-11 items-center justify-center rounded-xl bg-frozen-water/40 text-yale-blue">
                            <flux:icon name="globe-alt" class="size-5" />
                        </span>

                        <p class="mt-4 text-sm font-medium text-text-secondary">
                            My domains
                        </p>

                        <p class="mt-2 text-lg font-semibold text-yale-blue">
                            Not connected
                        </p>

                        <p class="mt-2 text-xs leading-5 text-text-muted">
                            Your registered domains will appear here.
                        </p>
                    </article>

                    <article class="rounded-card border border-border-subtle bg-white p-5 shadow-card">
                        <span class="flex size-11 items-center justify-center rounded-xl bg-sky-200/60 text-yale-blue">
                            <flux:icon name="server" class="size-5" />
                        </span>

                        <p class="mt-4 text-sm font-medium text-text-secondary">
                            My hosting
                        </p>

                        <p class="mt-2 text-lg font-semibold text-yale-blue">
                            Not connected
                        </p>

                        <p class="mt-2 text-xs leading-5 text-text-muted">
                            Your hosting services will appear here.
                        </p>
                    </article>

                    <article class="rounded-card border border-border-subtle bg-white p-5 shadow-card">
                        <span class="flex size-11 items-center justify-center rounded-xl bg-pacific-100 text-yale-blue">
                            <flux:icon name="document-text" class="size-5" />
                        </span>

                        <p class="mt-4 text-sm font-medium text-text-secondary">
                            Orders & invoices
                        </p>

                        <p class="mt-2 text-lg font-semibold text-yale-blue">
                            Not connected
                        </p>

                        <p class="mt-2 text-xs leading-5 text-text-muted">
                            Your order history and invoices will appear here.
                        </p>
                    </article>

                    <article class="rounded-card border border-border-subtle bg-white p-5 shadow-card">
                        <span class="flex size-11 items-center justify-center rounded-xl bg-pale-sky text-yale-blue">
                            <flux:icon name="question-mark-circle" class="size-5" />
                        </span>

                        <p class="mt-4 text-sm font-medium text-text-secondary">
                            Support requests
                        </p>

                        <p class="mt-2 text-lg font-semibold text-yale-blue">
                            Not connected
                        </p>

                        <p class="mt-2 text-xs leading-5 text-text-muted">
                            Your support conversations will appear here.
                        </p>
                    </article>
                @endif

            </div>
        </section>

        {{-- Development status and account information --}}
        <section class="grid grid-cols-1 gap-5 xl:grid-cols-3">
            <div class="rounded-card border border-border-subtle bg-white p-5 shadow-card sm:p-6 xl:col-span-2">
                <div class="flex items-start gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-frozen-water/40 text-yale-blue">
                        <flux:icon name="star" class="size-5" />
                    </span>

                    <div>
                        <h2 class="text-base font-semibold text-text-primary">
                            Platform development
                        </h2>

                        <p class="mt-1 text-sm leading-6 text-text-secondary">
                            We're establishing the shared interface before connecting live domain, hosting and billing operations.
                        </p>
                    </div>
                </div>

                <div class="mt-6 space-y-4">
                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm font-medium text-text-primary">
                                Dashboard foundation
                            </span>

                            <span class="rounded-full bg-frozen-water/50 px-2.5 py-1 text-xs font-semibold text-yale-blue">
                                In progress
                            </span>
                        </div>

                        <div class="mt-2 h-2 overflow-hidden rounded-full bg-surface-muted">
                            <div class="h-full w-2/3 rounded-full bg-pacific-blue"></div>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm font-medium text-text-primary">
                                Domain and hosting integration
                            </span>

                            <span class="rounded-full bg-surface-muted px-2.5 py-1 text-xs font-medium text-text-secondary">
                                Planned
                            </span>
                        </div>

                        <div class="mt-2 h-2 overflow-hidden rounded-full bg-surface-muted">
                            <div class="h-full w-0 rounded-full bg-pacific-blue"></div>
                        </div>
                    </div>
                </div>

                <p class="mt-4 text-xs leading-5 text-text-muted">
                    These indicators describe development stages only. They are not live operational metrics.
                </p>
            </div>

            <div class="rounded-card border border-border-subtle bg-white p-5 shadow-card sm:p-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-sky-200/60 text-yale-blue">
                        <flux:icon name="user" class="size-5" />
                    </span>

                    <div>
                        <h2 class="text-base font-semibold text-text-primary">
                            Account overview
                        </h2>

                        <p class="text-xs text-text-secondary">
                            Your current account
                        </p>
                    </div>
                </div>

                <div class="mt-5 space-y-4">
                    <div>
                        <p class="text-xs text-text-muted">
                            Name
                        </p>

                        <p class="mt-1 break-words text-sm font-medium text-text-primary">
                            {{ $user->name }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-text-muted">
                            Email address
                        </p>

                        <p class="mt-1 break-all text-sm font-medium text-text-primary">
                            {{ $user->email }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-text-muted">
                            Workspace role
                        </p>

                        <p class="mt-1 text-sm font-medium text-yale-blue">
                            {{ $isSuperAdmin ? 'Super Admin' : ($isAdmin ? 'Admin' : ($isSupport ? 'Support Staff' : ($isCustomer ? 'Customer' : 'Unassigned'))) }}
                        </p>
                    </div>

                    <div class="border-t border-border-subtle pt-4">
                        <a
                            href="{{ route('profile.edit') }}"
                            wire:navigate
                            class="inline-flex items-center gap-2 text-sm font-semibold text-yale-blue transition hover:text-pacific-600"
                        >
                            Manage account
                            <flux:icon name="arrow-up-right" class="size-4" />
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <footer class="border-t border-border-subtle py-4">
            <p class="text-center text-xs text-text-muted">
                © {{ now()->year }} Tech Digital Labs. All rights reserved.
            </p>
        </footer>
    </div>
</x-layouts::app>
