<x-layouts::app :title="'Customer Details'">
    <div class="mx-auto w-full max-w-[1400px] space-y-8">

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <p class="font-semibold">The account status could not be updated.</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Page heading --}}
        <section>
            <a
                href="{{ route('admin.customers.index') }}"
                class="inline-flex items-center gap-2 text-sm font-medium text-text-secondary transition hover:text-pacific-blue"
            >
                <flux:icon name="arrow-left" class="size-4" />
                Back to Customers
            </a>

            <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="mb-2 flex items-center gap-2">
                        <span class="size-2 rounded-full bg-pacific-blue"></span>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-text-secondary">
                            Customer Management
                        </p>
                    </div>

                    <h1 class="text-2xl font-semibold tracking-tight text-yale-blue sm:text-3xl">
                        Customer Details
                    </h1>

                    <p class="mt-2 text-sm text-text-secondary sm:text-base">
                        View this customer's profile and account information.
                    </p>
                </div>

                <span class="inline-flex w-fit items-center gap-2 rounded-full border border-border-subtle bg-white px-3 py-2 text-sm font-medium text-text-secondary">
                    <flux:icon name="user-circle" class="size-4 text-pacific-blue" />
                    Customer #{{ $customer->id }}
                </span>
            </div>
        </section>

        {{-- Customer profile --}}
        <section class="overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-card">

            <div class="bg-gradient-to-r from-frozen-water/50 to-white p-6 sm:p-8">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                    <div class="flex size-20 shrink-0 items-center justify-center rounded-2xl bg-white text-2xl font-semibold text-yale-blue shadow-sm ring-1 ring-border-subtle">
                        {{ $customer->initials() }}
                    </div>

                    <div class="min-w-0 flex-1">
                        <h2 class="break-words text-xl font-semibold text-yale-blue sm:text-2xl">
                            {{ $customer->name }}
                        </h2>

                        <p class="mt-2 break-all text-sm text-text-secondary">
                            {{ $customer->email }}
                        </p>

                        <div class="mt-4 flex flex-wrap items-center gap-2">
                            @if ($customer->account_status === 'active')
                                <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                                    <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                    Active account
                                </span>
                            @elseif ($customer->account_status === 'suspended')
                                <span class="inline-flex items-center gap-2 rounded-full bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700">
                                    <span class="size-1.5 rounded-full bg-rose-500"></span>
                                    Suspended account
                                </span>
                            @else
                                <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700">
                                    {{ \Illuminate\Support\Str::headline($customer->account_status ?? 'unknown') }}
                                </span>
                            @endif

                            @if ($customer->email_verified_at)
                                <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-medium text-emerald-700">
                                    <flux:icon name="check-circle" class="size-3.5" />
                                    Email verified
                                </span>
                            @else
                                <span class="inline-flex items-center gap-2 rounded-full bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700">
                                    <flux:icon name="clock" class="size-3.5" />
                                    Verification pending
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Account information --}}
            <div class="p-6 sm:p-8">
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-text-primary">
                        Account information
                    </h3>
                    <p class="mt-1 text-sm text-text-secondary">
                        Basic profile and account activity dates.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">

                    <div class="rounded-xl border border-border-subtle p-5">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 items-center justify-center rounded-xl bg-frozen-water/50 text-yale-blue">
                                <flux:icon name="user-circle" class="size-5" />
                            </span>
                            <div>
                                <p class="text-xs font-medium text-text-secondary">Full name</p>
                                <p class="mt-1 break-words font-semibold text-text-primary">
                                    {{ $customer->name }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-border-subtle p-5">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 items-center justify-center rounded-xl bg-frozen-water/50 text-yale-blue">
                                <flux:icon name="envelope" class="size-5" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-text-secondary">Email address</p>
                                <p class="mt-1 break-all font-semibold text-text-primary">
                                    {{ $customer->email }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-border-subtle p-5">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 items-center justify-center rounded-xl bg-frozen-water/50 text-yale-blue">
                                <flux:icon name="shield-check" class="size-5" />
                            </span>
                            <div>
                                <p class="text-xs font-medium text-text-secondary">Account role</p>
                                <p class="mt-1 font-semibold text-text-primary">Customer</p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-border-subtle p-5">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 items-center justify-center rounded-xl bg-frozen-water/50 text-yale-blue">
                                <flux:icon name="calendar-days" class="size-5" />
                            </span>
                            <div>
                                <p class="text-xs font-medium text-text-secondary">Registration date</p>
                                <p class="mt-1 font-semibold text-text-primary">
                                    {{ $customer->created_at?->format('M d, Y') ?? '—' }}
                                </p>
                                <p class="mt-1 text-xs text-text-secondary">
                                    {{ $customer->created_at?->format('h:i A') ?? '' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-border-subtle p-5">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 items-center justify-center rounded-xl bg-frozen-water/50 text-yale-blue">
                                <flux:icon name="check-badge" class="size-5" />
                            </span>
                            <div>
                                <p class="text-xs font-medium text-text-secondary">Email verification date</p>
                                <p class="mt-1 font-semibold text-text-primary">
                                    {{ $customer->email_verified_at?->format('M d, Y') ?? 'Not verified' }}
                                </p>
                                @if ($customer->email_verified_at)
                                    <p class="mt-1 text-xs text-text-secondary">
                                        {{ $customer->email_verified_at->format('h:i A') }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-border-subtle p-5">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 items-center justify-center rounded-xl bg-frozen-water/50 text-yale-blue">
                                <flux:icon name="arrow-path" class="size-5" />
                            </span>
                            <div>
                                <p class="text-xs font-medium text-text-secondary">Last profile update</p>
                                <p class="mt-1 font-semibold text-text-primary">
                                    {{ $customer->updated_at?->format('M d, Y') ?? '—' }}
                                </p>
                                <p class="mt-1 text-xs text-text-secondary">
                                    {{ $customer->updated_at?->format('h:i A') ?? '' }}
                                </p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        {{-- Account status information --}}
        <section class="rounded-2xl border border-border-subtle bg-white p-6 shadow-card sm:p-8">
            <div class="flex items-start gap-4">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-frozen-water/50 text-yale-blue">
                    <flux:icon name="information-circle" class="size-5" />
                </span>

                <div>
                    <h3 class="font-semibold text-text-primary">
                        Account access
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-text-secondary">
                        This customer's account is currently
                        <span class="font-semibold text-text-primary">
                            {{ \Illuminate\Support\Str::headline($customer->account_status ?? 'unknown') }}
                        </span>.
                        @if ($customer->account_status === 'suspended')
                            Access is restricted while the account remains suspended.
                        @else
                            The account is marked active. Any future access changes will be recorded in the audit log.
                        @endif
                    </p>

                    <p class="mt-2 text-xs leading-5 text-text-secondary">
                        Account status changes are permission-protected and recorded in the audit log.
                    </p>

                    {{-- Account status actions --}}
                    @can('customers.manage')
                        <div class="mt-6 border-t border-border-subtle pt-6">
                            @if (session('status'))
                                <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                                    {{ session('status') }}
                                </div>
                            @endif

                            @if ($customer->account_status === 'active')
                                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <p class="font-semibold text-text-primary">
                                            Suspend customer account
                                        </p>
                                        <p class="mt-1 text-sm leading-5 text-text-secondary">
                                            The customer will be prevented from accessing the portal while suspended.
                                        </p>
                                    </div>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.customers.status', $customer) }}"
                                        onsubmit="return confirm('Are you sure you want to suspend this customer account?');"
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <input type="hidden" name="status" value="suspended">

                                        <button
                                            type="submit"
                                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-rose-200 bg-white px-5 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300 focus:ring-offset-2 sm:w-auto"
                                        >
                                            <flux:icon name="shield-exclamation" class="size-4" />
                                            Suspend account
                                        </button>
                                    </form>
                                </div>
                            @elseif ($customer->account_status === 'suspended')
                                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <p class="font-semibold text-text-primary">
                                            Restore customer account
                                        </p>
                                        <p class="mt-1 text-sm leading-5 text-text-secondary">
                                            Restore the account's active status so the customer can access the portal again.
                                        </p>
                                    </div>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.customers.status', $customer) }}"
                                        onsubmit="return confirm('Are you sure you want to restore this customer account?');"
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <input type="hidden" name="status" value="active">

                                        <button
                                            type="submit"
                                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-yale-blue px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-pacific-blue focus:outline-none focus:ring-2 focus:ring-pacific-blue focus:ring-offset-2 sm:w-auto"
                                        >
                                            <flux:icon name="shield-check" class="size-4" />
                                            Restore account
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endcan
                </div>
            </div>
        </section>
        
        {{-- Customer Activity Timeline --}}
        <section class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-col gap-2 border-b border-gray-200 px-6 py-5 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                        Recent Activity
                    </h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        A record of actions associated with this customer account.
                    </p>
                </div>

                <span class="inline-flex w-fit items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                    {{ $activities->total() }} {{ Str::plural('event', $activities->total()) }}
                </span>
            </div>

            <div class="p-6">
                @forelse ($activities as $activity)
                    <div class="relative flex gap-4 pb-7 last:pb-0">
                        {{-- Timeline marker and connector --}}
                        <div class="relative flex flex-col items-center">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-600 ring-1 ring-blue-100 dark:bg-blue-900/30 dark:text-blue-300 dark:ring-blue-800">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                    class="h-5 w-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    aria-hidden="true">
                                    <path stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </span>

                            @unless ($loop->last)
                                <span class="absolute top-10 h-full w-px bg-gray-200 dark:bg-gray-700"></span>
                            @endunless
                        </div>

                        {{-- Activity details --}}
                        <div class="min-w-0 flex-1 pt-1">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <p class="font-medium text-gray-900 dark:text-white">
                                        {{ $activity->description }}
                                    </p>

                                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                        @if ($activity->actor)
                                            By {{ $activity->actor->name }}
                                        @else
                                            System or unavailable actor
                                        @endif
                                    </p>
                                </div>

                                <time
                                    datetime="{{ $activity->created_at->toIso8601String() }}"
                                    class="shrink-0 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{ $activity->created_at->format('M d, Y · h:i A') }}
                                </time>
                            </div>

                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-md bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                    {{ $activity->event }}
                                </span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="flex flex-col items-center justify-center py-10 text-center">
                        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                class="h-7 w-7"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.6"
                                aria-hidden="true">
                                <path stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>

                        <h3 class="mt-4 text-sm font-semibold text-gray-900 dark:text-white">
                            No activity recorded yet
                        </h3>

                        <p class="mt-1 max-w-sm text-sm text-gray-500 dark:text-gray-400">
                            Customer-related account activity will appear here when it is recorded.
                        </p>
                    </div>
                @endforelse

                @if ($activities->hasPages())
                    <div class="mt-6 border-t border-gray-200 pt-5 dark:border-gray-700">
                        {{ $activities->links() }}
                    </div>
                @endif
            </div>
        </section>

    </div>
</x-layouts::app>
