<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-[#f7fafc] text-[#243b53] antialiased">

    <flux:sidebar
        collapsible="mobile"
        class="!h-dvh border-e border-[#e6edf2] bg-white lg:fixed lg:inset-y-0 lg:start-0 lg:z-40 mt-10 lg:mt-0 overflow-y-auto lg:overflow-y-visible pt-10 lg:pt-4 pb-10 lg:pb-4"
    >
        <flux:sidebar.header class="hidden lg:block border-b border-[#edf2f6] px-4 py-4">
            <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
            <flux:sidebar.collapse class="lg:hidden" />
        </flux:sidebar.header>

        <div class="mx-3 mt-5 rounded-xl border border-[#e6edf2] bg-[#f7fafc] px-3 py-3">
            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-[#78909c]">
                Workspace
            </p>
            <p class="mt-1 text-sm font-semibold text-[#1b4965]">
                @if (auth()->user()->hasAnyRole(['super-admin', 'admin']))
                    Administration Portal
                @elseif (auth()->user()->hasRole('support-staff'))
                    Support Workspace
                @else
                    Customer Portal
                @endif
            </p>
        </div>
        
        <flux:sidebar.nav class="mt-5 px-2">

            {{-- Workspace --}}
            <flux:sidebar.group heading="Workspace">

                @if (auth()->user()->hasAnyRole(['super-admin', 'admin']))
                    <flux:sidebar.item
                        icon="squares-2x2"
                        :href="route('admin.dashboard')"
                        :current="request()->routeIs('admin.dashboard')"
                        wire:navigate
                    >
                        Dashboard
                    </flux:sidebar.item>

                @elseif (auth()->user()->hasRole('support-staff'))
                    <flux:sidebar.item
                        icon="squares-2x2"
                        :href="route('support.dashboard')"
                        :current="request()->routeIs('support.dashboard')"
                        wire:navigate
                    >
                        Dashboard
                    </flux:sidebar.item>

                @else
                    <flux:sidebar.item
                        icon="squares-2x2"
                        :href="route('customer.dashboard')"
                        :current="request()->routeIs('customer.dashboard')"
                        wire:navigate
                    >
                        Dashboard
                    </flux:sidebar.item>
                @endif

            </flux:sidebar.group>


            {{-- Administration and team management --}}
            @if (auth()->user()->hasAnyRole(['super-admin', 'admin']))

                <flux:sidebar.group heading="Management">

                    @can('customers.view')
                        <flux:sidebar.item
                            icon="users"
                            :href="route('admin.users.index')"
                            :current="request()->routeIs('admin.users.*')"
                            wire:navigate
                        >
                            Users
                        </flux:sidebar.item>

                        <flux:sidebar.item
                            icon="user-circle"
                            :href="route('admin.customers.index')"
                            :current="request()->routeIs('admin.customers.*')"
                            wire:navigate
                        >
                            Customers
                        </flux:sidebar.item>
                    @endcan

                    <flux:sidebar.item icon="globe-alt" href="#">
                        Domains
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="server" href="#">
                        Hosting
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="clipboard" href="#">
                        Orders
                    </flux:sidebar.item>

                    @can('audit-logs.view')
                        <flux:sidebar.item
                            icon="clipboard-document-list"
                            :href="route('admin.audit-logs.index')"
                            :current="request()->routeIs('admin.audit-logs.*')"
                            wire:navigate
                        >
                            Audit Logs
                        </flux:sidebar.item>
                    @endcan

                    <flux:sidebar.item icon="cog-8-tooth" href="#">
                        Settings
                    </flux:sidebar.item>

                </flux:sidebar.group>

            {{-- Support workspace --}}
            @elseif (auth()->user()->hasRole('support-staff'))

                <flux:sidebar.group heading="Support">

                    <flux:sidebar.item icon="question-mark-circle" href="#">
                        Support Tickets
                    </flux:sidebar.item>

                    @can('customers.view')
                        <flux:sidebar.item
                            icon="user-circle"
                            :href="route('admin.customers.index')"
                            :current="request()->routeIs('admin.customers.*')"
                            wire:navigate
                        >
                            Customers
                        </flux:sidebar.item>
                    @endcan

                </flux:sidebar.group>

            {{-- Customer workspace --}}
            @else

                <flux:sidebar.group heading="My Services">

                    <flux:sidebar.item icon="globe-alt" href="#">
                        My Domains
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="server" href="#">
                        My Hosting
                    </flux:sidebar.item>

                    @can('orders.view-own')
                        <flux:sidebar.item
                            icon="document-text"
                            :href="route('customer.orders.index')"
                            :current="request()->routeIs('customer.orders.*')"
                            wire:navigate
                        >
                            Orders
                        </flux:sidebar.item>
                    @endcan

                    <flux:sidebar.item icon="question-mark-circle" href="#">
                        Support Tickets
                    </flux:sidebar.item>

                    @if (auth()->user()->hasRole('customer'))
                        <flux:sidebar.item
                            icon="shopping-cart"
                            :href="route('customer.cart.index')"
                            :current="request()->routeIs(
                                'customer.cart.*',
                                'customer.checkout.*'
                            )"
                            wire:navigate
                        >
                            Shopping Cart
                        </flux:sidebar.item>
                    @endif

                </flux:sidebar.group>

            @endif

        </flux:sidebar.nav>


        <flux:spacer />

        <div class="mx-3 mb-4 rounded-xl border border-[#bee9e8] bg-[#f0fbfb] p-3">
            <div class="flex items-center gap-2">
                <flux:icon name="shield-check" class="size-5 text-[#1b4965]" />
                <div>
                    <p class="text-xs font-semibold text-[#1b4965]">
                        Secure Workspace
                    </p>
                    <p class="mt-0.5 text-xs text-[#78909c]">
                        Account protected
                    </p>
                </div>
            </div>
        </div>

        <div class="border-t border-[#e6edf2] p-3">
            <x-desktop-user-menu
                class="block"
                :name="auth()->user()->name"
            />
        </div>
    </flux:sidebar>

    <div class="relative min-h-dvh min-w-0 lg:ms-64">
        <flux:header
            class="sticky top-0 z-30 border-b border-[#e6edf2] bg-white/95 backdrop-blur"
        >
            <flux:sidebar.toggle
                class="lg:hidden"
                icon="bars-2"
                inset="left"
            />

            <div class="hidden lg:block min-w-0">
                <p class="truncate text-sm font-semibold text-[#1b4965]">
                    By Tech Digital Labs
                </p>
                <p class="text-xs text-[#78909c] sm:block">
                    Domain &amp; Hosting Portal
                </p>
            </div>
            <div class="lg:hidden min-w-0 items-center flex flex-row">
                <x-app-logo href="{{ route('dashboard') }}"/>
                <div>
                    <p class="truncate text-sm font-semibold text-[#1b4965] uppercase tracking-[0.12em]">
                        Domnex
                    </p>
                    <p class="text-xs text-[#78909c] sm:block">
                        By Tech Digital Labs
                    </p>
                </div>
            </div>

            <flux:spacer />

            <x-cart-link />

            <flux:dropdown position="bottom" align="end" class="hidden lg:block">
                <flux:profile
                    :name="auth()->user()->name"
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="px-3 py-2">
                            <p class="text-sm font-medium text-[#1b4965]">
                                {{ auth()->user()->name }}
                            </p>
                            <p class="mt-1 text-xs text-[#78909c]">
                                {{ auth()->user()->email }}
                            </p>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.item
                        :href="route('profile.edit')"
                        icon="cog"
                        wire:navigate
                    >
                        Account settings
                    </flux:menu.item>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                        >
                            Log out
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        <main class="w-full min-w-0 overflow-x-clip px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            {{ $slot }}
        </main>
    </div>

    @persist('toast')
        <flux:toast.group>
            <flux:toast />
        </flux:toast.group>
    @endpersist

    @fluxScripts
</body>
</html>
