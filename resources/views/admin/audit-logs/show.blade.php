<x-layouts::app :title="'Audit Log Details'">
    @php
        /*
        |--------------------------------------------------------------------------
        | Prepare safe display data
        |--------------------------------------------------------------------------
        */

        $event = (string) ($activityLog->event ?? 'unknown');
        $properties = is_array($activityLog->properties)
            ? $activityLog->properties
            : [];

        $actor = $activityLog->actor;
        $subject = $activityLog->subject;

        $subjectType = $activityLog->subject_type
            ? class_basename($activityLog->subject_type)
            : null;

        $subjectId = $activityLog->subject_id;

        $eventLabel = str($event)
            ->replace(['.', '_', '-'], ' ')
            ->headline()
            ->toString();

        $eventColor = match (true) {
            str_contains($event, 'deleted'),
            str_contains($event, 'failed'),
            str_contains($event, 'denied') => 'red',

            str_contains($event, 'created'),
            str_contains($event, 'completed'),
            str_contains($event, 'success') => 'green',

            str_contains($event, 'updated'),
            str_contains($event, 'changed') => 'blue',

            default => 'gray',
        };

        /*
         * These keys should never be displayed, even if an old log
         * contains them due to an earlier implementation.
         */
        $sensitiveKeyPattern =
            '/password|token|secret|api[_-]?key|authorization|cookie|credential|private[_-]?key|access[_-]?key|refresh[_-]?token|session[_-]?id/i';

        $safeProperties = collect($properties)
            ->reject(fn ($value, $key) =>
                preg_match($sensitiveKeyPattern, (string) $key)
            );

        /*
         * Only display a limited number of metadata entries.
         * The audit record remains unchanged in the database.
         */
        $safeProperties = $safeProperties->take(30);

        $formatValue = function ($value): string {
            if (is_null($value)) {
                return 'Not available';
            }

            if (is_bool($value)) {
                return $value ? 'Yes' : 'No';
            }

            if (is_array($value) || is_object($value)) {
                return json_encode(
                    $value,
                    JSON_PRETTY_PRINT |
                    JSON_UNESCAPED_SLASHES |
                    JSON_INVALID_UTF8_SUBSTITUTE
                ) ?: 'Unable to display value';
            }

            return (string) $value;
        };
    @endphp

    <div class="mx-auto max-w-7xl space-y-6">

        {{-- Breadcrumbs --}}
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <a
                href="{{ route('admin.dashboard') }}"
                class="text-text-secondary transition hover:text-yale-blue"
            >
                Dashboard
            </a>

            <span class="text-text-secondary">/</span>

            <a
                href="{{ route('admin.audit-logs.index') }}"
                class="text-text-secondary transition hover:text-yale-blue"
            >
                Audit Logs
            </a>

            <span class="text-text-secondary">/</span>

            <span class="font-medium text-text-primary">
                Log #{{ $activityLog->id }}
            </span>
        </div>

        {{-- Page header --}}
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold tracking-tight text-text-primary sm:text-3xl">
                        Audit Log Details
                    </h1>

                    <span
                        @class([
                            'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold',
                            'bg-red-50 text-red-700' => $eventColor === 'red',
                            'bg-green-50 text-green-700' => $eventColor === 'green',
                            'bg-blue-50 text-blue-700' => $eventColor === 'blue',
                            'bg-gray-100 text-gray-700' => $eventColor === 'gray',
                        ])
                    >
                        {{ $eventLabel }}
                    </span>
                </div>

                <p class="mt-2 text-sm leading-6 text-text-secondary">
                    Review what happened, who performed the action, and which
                    record was affected.
                </p>
            </div>

            <a
                href="{{ route('admin.audit-logs.index', request()->query()) }}"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-border-subtle bg-white px-4 py-2.5 text-sm font-semibold text-text-primary shadow-sm transition hover:bg-frozen-water"
            >
                <x-flux::icon name="arrow-left" class="size-4" />
                Back to Audit Logs
            </a>
        </div>

        {{-- Main activity summary --}}
        <div class="overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-card">
            <div class="border-b border-border-subtle px-5 py-5 sm:px-6">
                <div class="flex items-start gap-4">
                    <div class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-frozen-water text-yale-blue">
                        <x-flux::icon name="shield-check" class="size-6" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-text-secondary">
                            Activity description
                        </p>

                        <h2 class="mt-2 break-words text-lg font-semibold text-text-primary">
                            {{ $activityLog->description ?: 'No description available' }}
                        </h2>

                        <p class="mt-2 text-sm text-text-secondary">
                            Event:
                            <span class="font-medium text-text-primary">
                                {{ $event }}
                            </span>
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-0 divide-y divide-border-subtle sm:grid-cols-2 sm:divide-x sm:divide-y-0">
                <div class="px-5 py-5 sm:px-6">
                    <p class="text-sm text-text-secondary">Log ID</p>
                    <p class="mt-2 font-semibold text-text-primary">
                        #{{ $activityLog->id }}
                    </p>
                </div>

                <div class="px-5 py-5 sm:px-6">
                    <p class="text-sm text-text-secondary">Recorded at</p>
                    <p class="mt-2 font-semibold text-text-primary">
                        {{ $activityLog->created_at?->format('d M Y, h:i:s A') ?? 'Not available' }}
                    </p>

                    @if ($activityLog->created_at)
                        <p class="mt-1 text-xs text-text-secondary">
                            {{ $activityLog->created_at->diffForHumans() }}
                        </p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Actor and affected record --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

            {{-- Actor --}}
            <section class="overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-card">
                <div class="flex items-center gap-3 border-b border-border-subtle px-5 py-4 sm:px-6">
                    <div class="flex size-10 items-center justify-center rounded-xl bg-frozen-water text-yale-blue">
                        <x-flux::icon name="user-circle" class="size-5" />
                    </div>

                    <div>
                        <h2 class="font-semibold text-text-primary">
                            Performed By
                        </h2>

                        <p class="mt-1 text-xs text-text-secondary">
                            Account responsible for this activity
                        </p>
                    </div>
                </div>

                <div class="space-y-4 p-5 sm:p-6">
                    @if ($actor)
                        <div class="flex items-center gap-3">
                            <div class="flex size-11 shrink-0 items-center justify-center rounded-full bg-frozen-water text-sm font-bold text-yale-blue">
                                {{ str($actor->name)->trim()->substr(0, 1)->upper() }}
                            </div>

                            <div class="min-w-0">
                                <p class="break-words font-semibold text-text-primary">
                                    {{ $actor->name }}
                                </p>

                                <p class="break-all text-sm text-text-secondary">
                                    {{ $actor->email }}
                                </p>
                            </div>
                        </div>

                        <div class="border-t border-border-subtle pt-4">
                            <p class="text-xs font-medium uppercase tracking-wide text-text-secondary">
                                User ID
                            </p>

                            <p class="mt-1 text-sm font-medium text-text-primary">
                                #{{ $actor->id }}
                            </p>
                        </div>
                    @elseif ($activityLog->actor_id)
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                            <p class="text-sm font-semibold text-amber-900">
                                Actor account unavailable
                            </p>

                            <p class="mt-1 text-sm text-amber-800">
                                The account associated with this log may have
                                been deleted or is no longer available.
                            </p>

                            <p class="mt-2 text-xs text-amber-800">
                                Recorded actor ID: #{{ $activityLog->actor_id }}
                            </p>
                        </div>
                    @else
                        <div class="rounded-xl bg-frozen-water p-4">
                            <p class="text-sm font-semibold text-text-primary">
                                System or unauthenticated activity
                            </p>

                            <p class="mt-1 text-sm text-text-secondary">
                                No authenticated actor was recorded for this event.
                            </p>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Subject --}}
            <section class="overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-card">
                <div class="flex items-center gap-3 border-b border-border-subtle px-5 py-4 sm:px-6">
                    <div class="flex size-10 items-center justify-center rounded-xl bg-frozen-water text-yale-blue">
                        <x-flux::icon name="circle-stack" class="size-5" />
                    </div>

                    <div>
                        <h2 class="font-semibold text-text-primary">
                            Affected Record
                        </h2>

                        <p class="mt-1 text-xs text-text-secondary">
                            Model or database record associated with this event
                        </p>
                    </div>
                </div>

                <div class="space-y-4 p-5 sm:p-6">
                    @if ($subjectType && $subjectId)
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-text-secondary">
                                Record type
                            </p>

                            <p class="mt-1 font-semibold text-text-primary">
                                {{ $subjectType }}
                            </p>
                        </div>

                        <div class="border-t border-border-subtle pt-4">
                            <p class="text-xs font-medium uppercase tracking-wide text-text-secondary">
                                Record ID
                            </p>

                            <p class="mt-1 font-semibold text-text-primary">
                                #{{ $subjectId }}
                            </p>
                        </div>

                        @if ($subject)
                            @if (isset($subject->name))
                                <div class="border-t border-border-subtle pt-4">
                                    <p class="text-xs font-medium uppercase tracking-wide text-text-secondary">
                                        Record name
                                    </p>

                                    <p class="mt-1 break-words text-sm font-medium text-text-primary">
                                        {{ $subject->name }}
                                    </p>
                                </div>
                            @endif

                            @if (isset($subject->email))
                                <div class="border-t border-border-subtle pt-4">
                                    <p class="text-xs font-medium uppercase tracking-wide text-text-secondary">
                                        Record email
                                    </p>

                                    <p class="mt-1 break-all text-sm font-medium text-text-primary">
                                        {{ $subject->email }}
                                    </p>
                                </div>
                            @endif
                        @else
                            <div class="rounded-xl bg-frozen-water p-3">
                                <p class="text-sm text-text-secondary">
                                    The related record is no longer available.
                                    The audit entry itself is retained.
                                </p>
                            </div>
                        @endif
                    @else
                        <div class="rounded-xl bg-frozen-water p-4">
                            <p class="text-sm font-semibold text-text-primary">
                                No affected record linked
                            </p>

                            <p class="mt-1 text-sm text-text-secondary">
                                This event was recorded without an associated model record.
                            </p>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- Recorded properties --}}
        <section class="overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-card">
            <div class="flex items-center gap-3 border-b border-border-subtle px-5 py-4 sm:px-6">
                <div class="flex size-10 items-center justify-center rounded-xl bg-frozen-water text-yale-blue">
                    <x-flux::icon name="document-text" class="size-5" />
                </div>

                <div>
                    <h2 class="font-semibold text-text-primary">
                        Recorded Details
                    </h2>

                    <p class="mt-1 text-xs text-text-secondary">
                        Safe metadata captured when the activity was recorded
                    </p>
                </div>
            </div>

            <div class="p-5 sm:p-6">
                @if ($safeProperties->isNotEmpty())
                    <div class="divide-y divide-border-subtle">
                        @foreach ($safeProperties as $key => $value)
                            <div class="grid grid-cols-1 gap-2 py-4 first:pt-0 last:pb-0 sm:grid-cols-3 sm:gap-6">
                                <div class="min-w-0">
                                    <p class="break-words text-sm font-medium text-text-primary">
                                        {{ str((string) $key)->replace(['_', '-'], ' ')->headline() }}
                                    </p>

                                    <p class="mt-1 break-all text-xs text-text-secondary">
                                        {{ $key }}
                                    </p>
                                </div>

                                <div class="min-w-0 sm:col-span-2">
                                    @if (is_array($value) || is_object($value))
                                        <pre class="overflow-x-auto whitespace-pre-wrap break-words rounded-xl bg-frozen-water p-3 text-xs leading-5 text-text-primary">{{ $formatValue($value) }}</pre>
                                    @else
                                        <p class="break-words text-sm leading-6 text-text-secondary">
                                            {{ $formatValue($value) }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if (count($properties) > 30)
                        <p class="mt-5 rounded-xl bg-frozen-water p-3 text-xs leading-5 text-text-secondary">
                            For readability, only the first 30 metadata entries are displayed.
                        </p>
                    @endif
                @else
                    <div class="py-8 text-center">
                        <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-frozen-water text-text-secondary">
                            <x-flux::icon name="file-search" class="size-6" />
                        </div>

                        <h3 class="mt-4 font-semibold text-text-primary">
                            No additional details
                        </h3>

                        <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-text-secondary">
                            This activity does not contain any additional safe metadata.
                        </p>
                    </div>
                @endif
            </div>
        </section>

        {{-- Request information --}}
        <section class="overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-card">
            <div class="flex items-center gap-3 border-b border-border-subtle px-5 py-4 sm:px-6">
                <div class="flex size-10 items-center justify-center rounded-xl bg-frozen-water text-yale-blue">
                    <x-flux::icon name="information-circle" class="size-5" />
                </div>

                <div>
                    <h2 class="font-semibold text-text-primary">
                        Request Information
                    </h2>

                    <p class="mt-1 text-xs text-text-secondary">
                        Technical context recorded for this request
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-wide text-text-secondary">
                        IP Address
                    </p>

                    <p class="mt-2 break-all font-mono text-sm text-text-primary">
                        {{ $activityLog->ip_address ?: 'Not recorded' }}
                    </p>
                </div>

                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-wide text-text-secondary">
                        User Agent
                    </p>

                    <p class="mt-2 break-words text-sm leading-6 text-text-secondary">
                        {{ $activityLog->user_agent ?: 'Not recorded' }}
                    </p>
                </div>
            </div>
        </section>

        {{-- Security note --}}
        <div class="flex items-start gap-3 rounded-2xl border border-border-subtle bg-frozen-water p-4 sm:p-5">
            <x-flux::icon name="shield-check" class="mt-0.5 size-5 shrink-0 text-yale-blue" />

            <div>
                <p class="text-sm font-semibold text-text-primary">
                    Audit integrity and security
                </p>

                <p class="mt-1 text-sm leading-6 text-text-secondary">
                    This page is read-only. Sensitive metadata keys are hidden
                    from display, and the original audit record is not modified.
                    Access is controlled by the audit-log permission assigned
                    to your account.
                </p>
            </div>
        </div>

    </div>
</x-layouts::app>
