<x-layouts::app :title="'Audit Logs'">
    <div class="mx-auto w-full max-w-[1600px] space-y-8">

        {{-- Page heading --}}
        <section class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-3 flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.16em] text-text-secondary">
                    <flux:icon name="shield-check" class="size-4 text-pacific-blue" />
                    Security &amp; Administration
                </div>

                <h1 class="text-2xl font-semibold tracking-tight text-yale-blue sm:text-3xl">
                    Audit Logs
                </h1>

                <p class="mt-2 max-w-2xl text-sm leading-6 text-text-secondary">
                    Review administrative activity and track important account changes across your Domnex portal.
                </p>
            </div>

            <div class="inline-flex w-fit items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-800">
                <span class="size-2 rounded-full bg-emerald-500"></span>
                Read-only activity
            </div>
        </section>

        {{-- Summary cards --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-border-subtle bg-white p-5 shadow-card">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-text-secondary">Total Activities</p>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-yale-blue">
                            {{ number_format($statistics['total']) }}
                        </p>
                        <p class="mt-2 text-xs text-text-secondary">All recorded events</p>
                    </div>
                    <span class="flex size-11 items-center justify-center rounded-xl bg-frozen-water/60 text-yale-blue">
                        <flux:icon name="rectangle-stack" class="size-5" />
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-border-subtle bg-white p-5 shadow-card">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-text-secondary">Today's Activity</p>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-yale-blue">
                            {{ number_format($statistics['today']) }}
                        </p>
                        <p class="mt-2 text-xs text-text-secondary">Events recorded today</p>
                    </div>
                    <span class="flex size-11 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                        <flux:icon name="calendar-days" class="size-5" />
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-border-subtle bg-white p-5 shadow-card">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-text-secondary">Users Created</p>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-yale-blue">
                            {{ number_format($statistics['user_created']) }}
                        </p>
                        <p class="mt-2 text-xs text-text-secondary">Account creation events</p>
                    </div>
                    <span class="flex size-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                        <flux:icon name="user-plus" class="size-5" />
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-border-subtle bg-white p-5 shadow-card">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-text-secondary">Users Updated</p>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-yale-blue">
                            {{ number_format($statistics['user_updated']) }}
                        </p>
                        <p class="mt-2 text-xs text-text-secondary">Account update events</p>
                    </div>
                    <span class="flex size-11 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                        <flux:icon name="user-circle" class="size-5" />
                    </span>
                </div>
            </div>
        </section>

        {{-- Search and filters --}}
        <section class="overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-card">
            <div class="border-b border-border-subtle px-5 py-5 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-frozen-water/60 text-yale-blue">
                        <flux:icon name="ellipsis-horizontal-circle" class="size-5" />
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-text-primary">Find activity</h2>
                        <p class="mt-1 text-sm text-text-secondary">
                            Narrow the records by event, administrator, or date.
                        </p>
                    </div>
                </div>
            </div>

            <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="space-y-5 p-5 sm:p-6">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <div class="xl:col-span-1">
                        <label for="magnifying-glass" class="mb-2 block text-sm font-medium text-text-primary">
                            Search activity
                        </label>
                        <div class="relative">
                            <flux:icon name="magnifying-glass" class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-text-secondary" />
                            <input
                                id="search"
                                name="search"
                                type="search"
                                value="{{ $filters['search'] ?? '' }}"
                                maxlength="100"
                                placeholder="Description, event, or actor..."
                                class="w-full rounded-xl border border-border-subtle bg-white py-3 pe-4 ps-10 text-sm text-text-primary outline-none transition placeholder:text-text-secondary/70 focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                            />
                        </div>
                    </div>

                    <div>
                        <label for="event" class="mb-2 block text-sm font-medium text-text-primary">
                            Event type
                        </label>
                        <select
                            id="event"
                            name="event"
                            class="w-full rounded-xl border border-border-subtle bg-white px-3 py-3 text-sm text-text-primary outline-none transition focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                        >
                            <option value="">All events</option>
                            @foreach ($events as $event)
                                <option value="{{ $event }}" @selected(($filters['event'] ?? '') === $event)>
                                    {{ str($event)->replace('.', ' ')->headline() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="actor" class="mb-2 block text-sm font-medium text-text-primary">
                            Performed by
                        </label>
                        <select
                            id="actor"
                            name="actor"
                            class="w-full rounded-xl border border-border-subtle bg-white px-3 py-3 text-sm text-text-primary outline-none transition focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                        >
                            <option value="">All actors</option>
                            @foreach ($actors as $actor)
                                <option value="{{ $actor->id }}" @selected((string) ($filters['actor'] ?? '') === (string) $actor->id)>
                                    {{ $actor->name }} ({{ $actor->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="from" class="mb-2 block text-sm font-medium text-text-primary">
                            From date
                        </label>
                        <input
                            id="from"
                            name="from"
                            type="date"
                            value="{{ $filters['from'] ?? '' }}"
                            max="{{ now()->toDateString() }}"
                            class="w-full rounded-xl border border-border-subtle bg-white px-3 py-3 text-sm text-text-primary outline-none transition focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                        />
                    </div>

                    <div>
                        <label for="to" class="mb-2 block text-sm font-medium text-text-primary">
                            To date
                        </label>
                        <input
                            id="to"
                            name="to"
                            type="date"
                            value="{{ $filters['to'] ?? '' }}"
                            max="{{ now()->toDateString() }}"
                            class="w-full rounded-xl border border-border-subtle bg-white px-3 py-3 text-sm text-text-primary outline-none transition focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                        />
                    </div>

                    <div class="flex flex-col pt-6 justify-end gap-3 sm:flex-row">
                        <a
                            href="{{ route('admin.audit-logs.index') }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-frozen-water border border-yale-blue px-4 py-2 text-sm font-semibold text-text-secondary transition hover:bg-surface-muted"
                        >
                            <flux:icon name="arrow-path" class="size-4" />
                            Reset
                        </a>

                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-yale-blue px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-pacific-blue focus:outline-none focus:ring-2 focus:ring-pacific-blue focus:ring-offset-2"
                        >
                            <flux:icon name="magnifying-glass" class="size-4" />
                            Apply Filters
                        </button>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        <p class="font-semibold">Please check your filters.</p>
                        <ul class="mt-1 list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </form>
        </section>

        {{-- Activity table --}}
        <section class="overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-card">
            <div class="flex flex-col gap-3 border-b border-border-subtle px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h2 class="text-base font-semibold text-text-primary">Activity history</h2>
                    <p class="mt-1 text-sm text-text-secondary">
                        Review recorded actions and inspect their details.
                    </p>
                </div>

                <span class="inline-flex w-fit items-center rounded-lg border border-border-subtle bg-surface-muted px-3 py-2 text-xs font-semibold text-text-secondary">
                    {{ number_format($logs->total()) }} {{ \Illuminate\Support\Str::plural('record', $logs->total()) }}
                </span>
            </div>

            @if ($logs->isEmpty())
                <div class="px-6 py-16 text-center">
                    <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-frozen-water/60 text-yale-blue">
                        <flux:icon name="magnifying-glass-circle" class="size-7" />
                    </span>
                    <h3 class="mt-5 text-base font-semibold text-text-primary">No activity found</h3>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-text-secondary">
                        No audit records match your current filters. Try another search or reset the filters.
                    </p>
                    <a
                        href="{{ route('admin.audit-logs.index') }}"
                        class="mt-5 inline-flex items-center gap-2 rounded-xl bg-yale-blue px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-pacific-blue"
                    >
                        Clear filters
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="border-b border-border-subtle bg-surface-muted/70 text-xs uppercase tracking-wider text-text-secondary">
                            <tr>
                                <th scope="col" class="px-6 py-4 font-semibold">Activity</th>
                                <th scope="col" class="px-6 py-4 font-semibold">Performed by</th>
                                <th scope="col" class="px-6 py-4 font-semibold">Affected record</th>
                                <th scope="col" class="px-6 py-4 font-semibold">Date &amp; time</th>
                                <th scope="col" class="px-6 py-4 text-right font-semibold">Details</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-border-subtle">
                            @foreach ($logs as $log)
                                <tr class="transition hover:bg-surface-muted/40">
                                    <td class="px-6 py-4">
                                        <div class="flex items-start gap-3">
                                            <span class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-xl
                                                {{ str_starts_with($log->event, 'user.created') ? 'bg-emerald-50 text-emerald-700' : (str_starts_with($log->event, 'user.updated') ? 'bg-sky-50 text-sky-700' : 'bg-frozen-water/60 text-yale-blue') }}">
                                                <flux:icon
                                                    name="{{ str_starts_with($log->event, 'user.created') ? 'user-plus' : (str_starts_with($log->event, 'user.updated') ? 'user-circle' : 'rectangle-stack') }}"
                                                    class="size-4"
                                                />
                                            </span>

                                            <div class="min-w-0">
                                                <p class="font-semibold text-text-primary">
                                                    {{ str($log->event)->replace('.', ' ')->headline() }}
                                                </p>
                                                <p class="mt-1 max-w-sm leading-5 text-text-secondary">
                                                    {{ $log->description }}
                                                </p>
                                                <span class="mt-2 inline-flex rounded-md border border-border-subtle bg-white px-2 py-1 font-mono text-[11px] text-text-secondary">
                                                    #{{ $log->id }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-6 py-4">
                                        @if ($log->actor)
                                            <p class="font-medium text-text-primary">{{ $log->actor->name }}</p>
                                            <p class="mt-1 text-xs text-text-secondary">{{ $log->actor->email }}</p>
                                        @else
                                            <span class="inline-flex items-center gap-2 text-text-secondary">
                                                <flux:icon name="user-circle" class="size-4" />
                                                System / deleted user
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4">
                                        @if ($log->subject_type && $log->subject_id)
                                            <p class="font-medium text-text-primary">
                                                {{ class_basename($log->subject_type) }}
                                            </p>
                                            <p class="mt-1 text-xs text-text-secondary">
                                                Record #{{ $log->subject_id }}
                                            </p>
                                        @else
                                            <span class="text-text-secondary">—</span>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4">
                                        <p class="whitespace-nowrap font-medium text-text-primary">
                                            {{ $log->created_at?->format('M d, Y') ?? '—' }}
                                        </p>
                                        <p class="mt-1 whitespace-nowrap text-xs text-text-secondary">
                                            {{ $log->created_at?->format('h:i:s A') ?? '' }}
                                        </p>
                                    </td>

                                    <td class="px-6 py-4 text-right">
                                        <a
                                            href="{{ route('admin.audit-logs.show', $log) }}"
                                            wire:navigate
                                            aria-label="View audit record {{ $log->id }}"
                                            title="View activity details"
                                            class="inline-flex size-9 items-center justify-center rounded-lg border border-border-subtle text-text-secondary transition hover:border-pacific-200 hover:bg-frozen-water/40 hover:text-yale-blue"
                                        >
                                            <flux:icon name="eye" class="size-4" />
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-border-subtle px-5 py-4 sm:px-6">
                    {{ $logs->onEachSide(1)->links() }}
                </div>
            @endif
        </section>

        {{-- Security note --}}
        <div class="flex items-start gap-3 rounded-2xl border border-sky-200 bg-sky-50/70 p-4 sm:p-5">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-white text-sky-700 shadow-sm">
                <flux:icon name="shield-check" class="size-5" />
            </span>
            <div>
                <p class="text-sm font-semibold text-sky-900">Audit history is read-only</p>
                <p class="mt-1 text-sm leading-6 text-sky-800/80">
                    These records help investigate account changes and administrative actions. Only authorized staff can access this page.
                </p>
            </div>
        </div>
    </div>
</x-layouts::app>
