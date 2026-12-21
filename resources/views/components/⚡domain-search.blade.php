<?php

use App\Jobs\CheckDomainAvailability;
use App\Services\DynadotService;
use App\Services\Commerce\PublicDomainResult;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

new class extends Component
{
    public string $domain = '';

    public string $searchId = '';

    public string $searchStatus = '';

    public string $requestedDomain = '';

    public array $results = [];

    public string $errorMessage = '';

    public function search(DynadotService $dynadot): void
    {
        $this->reset([
            'searchId',
            'searchStatus',
            'requestedDomain',
            'results',
            'errorMessage',
        ]);

        $input = strtolower(trim($this->domain));
        $input = preg_replace('#^https?://#i', '', $input) ?? $input;
        $input = preg_replace('#^www\.#i', '', $input) ?? $input;
        $input = preg_replace('~[/?#].*$~', '', $input) ?? $input;
        $input = rtrim($input, '.');

        if (
            $input === ''
            || strlen($input) > 253
            || str_contains($input, '@')
            || str_contains($input, ':')
            || filter_var($input, FILTER_VALIDATE_IP)
        ) {
            $this->errorMessage = 'Please enter a valid domain name.';
            return;
        }

        $parts = explode('.', $input);

        if (count($parts) > 2) {
            $this->errorMessage = 'Please enter a domain name such as example.com.';
            return;
        }

        $extension = null;
        $domainName = $input;

        if (count($parts) === 2) {
            [$domainName, $extension] = $parts;
        }

        try {
            $domains = $dynadot->buildDomains($domainName, $extension);
        } catch (\InvalidArgumentException $exception) {
            $this->errorMessage = $exception->getMessage();
            return;
        }

        $this->requestedDomain = $extension
            ? "{$domainName}.{$extension}"
            : $domainName;

        $limiterKey = 'domnex-domain-search:' . request()->ip();

        if (RateLimiter::tooManyAttempts($limiterKey, 10)) {
            $this->errorMessage = 'Too many searches. Please wait a minute and try again.';
            return;
        }

        RateLimiter::hit($limiterKey, 60);

        $this->searchId = (string) Str::uuid();
        $this->searchStatus = 'pending';

        Cache::put(
            'domnex:domain-search:' . $this->searchId,
            [
                'status' => 'pending',
                'domain' => $domainName,
                'results' => null,
                'message' => null,
            ],
            now()->addMinutes(10)
        );

        CheckDomainAvailability::dispatch(
            $domainName,
            $this->searchId,
            $extension
        );
    }

    public function refreshSearchStatus(): void
    {
        if (! Str::isUuid($this->searchId)) {
            return;
        }

        $state = Cache::get('domnex:domain-search:' . $this->searchId);

        if (! is_array($state)) {
            $this->searchStatus = 'failed';
            $this->errorMessage = 'Your search has expired. Please search again.';
            return;
        }

        $this->searchStatus = $state['status'] ?? 'failed';

        if ($this->searchStatus === 'completed') {
            $this->results = is_array($state['results'] ?? null)
                ? PublicDomainResult::collection($state['results'])
                : [];

            if ($this->requestedDomain !== '') {
                usort($this->results, function (array $a, array $b): int {
                    return (int) (strtolower($b['domain'] ?? '') === strtolower($this->requestedDomain))
                        <=> (int) (strtolower($a['domain'] ?? '') === strtolower($this->requestedDomain));
                });
            }
        }

        if ($this->searchStatus === 'failed') {
            $this->errorMessage = $state['message']
                ?? 'We could not complete your search. Please try again.';
        }
    }
};
?>

<div class="min-h-screen bg-slate-50 text-slate-900">

    @if ($errors->has('cart') || $errors->has('domain'))
        <div class="mx-auto max-w-7xl px-5 pt-5 sm:px-8">
            <div role="alert"
                class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                {{ $errors->first('cart') ?: $errors->first('domain') }}
            </div>
        </div>
    @endif

    <section class="relative isolate overflow-hidden bg-white">
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-cyan-50 via-white to-blue-50"></div>

        <div class="mx-auto max-w-7xl px-5 py-20 sm:px-8 sm:py-28 lg:py-32">
            <div class="mx-auto max-w-3xl text-center">
                <span class="inline-flex items-center gap-2 rounded-full border border-cyan-100 bg-white/80 px-4 py-2 text-sm font-medium text-sky-800 shadow-sm">
                    <span class="size-2 rounded-full bg-emerald-500"></span>
                    Find your place on the web
                </span>

                <h1 class="mt-7 text-4xl font-semibold tracking-tight text-slate-950 sm:text-5xl lg:text-6xl">
                    Your next big idea
                    <span class="block text-sky-700">starts with a domain.</span>
                </h1>

                <p class="mx-auto mt-6 max-w-2xl text-base leading-7 text-slate-600 sm:text-lg">
                    Find the right domain for your brand, business, or next big project.
                    Search your name and explore available extensions.
                </p>

                <form wire:submit="search" class="mx-auto mt-10 max-w-2xl">
                    <label for="domain" class="sr-only">Search for a domain name</label>

                    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-xl shadow-slate-200/60 sm:flex-row sm:items-center">
                        <div class="flex min-w-0 flex-1 items-center gap-3 px-3">
                            <svg class="size-6 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"></path>
                            </svg>

                            <input
                                id="domain"
                                type="text"
                                wire:model="domain"
                                placeholder="Search your domain, e.g. mybrand.com"
                                autocomplete="url"
                                maxlength="253"
                                class="w-full min-w-0 border-0 bg-transparent py-3 text-base text-slate-900 outline-none placeholder:text-slate-400 focus:ring-0"
                                style="outline: 0px !important; box-shadow: none !important;"
                            />
                        </div>

                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="search"
                            class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-sky-700 px-7 py-3 text-sm font-semibold text-white transition hover:bg-sky-800 focus:outline-none focus:ring-2 focus:ring-sky-600 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-70"
                        >
                            <span wire:loading.remove wire:target="search">Search domains</span>
                            <span wire:loading wire:target="search">Searching...</span>
                        </button>
                    </div>

                    @error('domain')
                        <p class="mt-2 text-left text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    <p class="mt-3 text-sm text-slate-500">
                        Popular extensions: .com · .net · .org · .tech · .io · .ai
                    </p>
                </form>

                @if ($errorMessage !== '')
                    <div role="alert" class="mx-auto mt-6 max-w-2xl rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-left text-sm text-red-700">
                        {{ $errorMessage }}
                    </div>
                @endif
            </div>
        </div>
    </section>

    @if ($searchStatus !== '')
        <section
            class="mx-auto max-w-5xl px-5 py-12 sm:px-8"
            @if (in_array($searchStatus, ['pending', 'processing'], true))
                wire:poll.2s="refreshSearchStatus"
            @endif
        >
            <div class="mb-7">
                <p class="text-sm font-medium text-sky-700">DOMAIN SEARCH</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">
                    Search results for
                    <span class="text-sky-700">{{ $requestedDomain }}</span>
                </h2>
            </div>

            @if (in_array($searchStatus, ['pending', 'processing'], true))
                <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
                    <div class="mx-auto size-9 animate-spin rounded-full border-4 border-slate-200 border-t-sky-700"></div>
                    <p class="mt-4 font-medium text-slate-900">Checking domain availability</p>
                    <p class="mt-1 text-sm text-slate-500">This may take a few moments.</p>
                </div>
            @elseif ($searchStatus === 'completed')
                @if (count($results) > 0)
                    <div class="space-y-3">
                        @foreach ($results as $result)
                            @php
                                $isExactDomain = $requestedDomain !== ''
                                    && strtolower($result['domain'] ?? '') === strtolower($requestedDomain);

                                $isAvailable = ($result['status'] ?? '') === 'available'
                                    && ($result['available'] ?? false) === true;

                                $isRegistered = ($result['status'] ?? '') === 'registered';

                                $isError = ! $isAvailable && ! $isRegistered;
                            @endphp

                            <article
                                wire:key="domain-result-{{ $result['domain'] ?? $loop->index }}"
                                class="flex flex-col gap-4 rounded-2xl border p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6
                                    {{ $isExactDomain ? 'border-sky-300 bg-sky-50/70 ring-1 ring-sky-200' : 'border-slate-200 bg-white' }}"
                            >
                                <div class="flex min-w-0 items-start gap-3">
                                    <div class="flex size-11 shrink-0 items-center justify-center rounded-xl {{ $isExactDomain ? 'bg-sky-100 text-sky-700' : 'bg-slate-100 text-slate-600' }}">
                                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9"></circle>
                                            <path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"></path>
                                        </svg>
                                    </div>

                                    <div class="min-w-0 pt-0.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="break-all text-base font-semibold text-slate-950 sm:text-lg">
                                                {{ $result['domain'] ?? 'Unknown domain' }}
                                            </h3>

                                            @if ($isExactDomain)
                                                <span class="rounded-full bg-sky-700 px-2.5 py-1 text-xs font-semibold text-white">
                                                    Exact match
                                                </span>
                                            @endif
                                        </div>

                                        <p class="mt-1 text-sm {{ $isAvailable ? 'text-emerald-700' : ($isRegistered ? 'text-slate-500' : 'text-amber-700') }}">
                                            @if ($isAvailable)
                                                Available to register
                                            @elseif ($isRegistered)
                                                Already registered
                                            @else
                                                Availability could not be confirmed
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <div class="flex w-full shrink-0 flex-col gap-4 border-t border-slate-100 pt-4 sm:w-auto sm:flex-row sm:items-center sm:justify-end sm:gap-5 sm:border-t-0 sm:pt-0">

                                    @if ($isAvailable)
                                        @php
                                            $hasPricing = ($result['pricing_available'] ?? false)
                                                && is_numeric($result['registration_price'] ?? null)
                                                && is_numeric($result['renewal_price'] ?? null);

                                            $currency = $result['currency'] ?? 'USD';
                                        @endphp

                                        @if ($hasPricing)
                                            <div class="flex flex-col gap-1.5 sm:min-w-[145px]">
                                                <div class="flex items-center justify-between gap-3 text-sm">
                                                    <span class="text-slate-500">Register</span>
                                                    <span class="font-semibold tabular-nums text-slate-900">
                                                        {{ $currency }} {{ number_format((float) $result['registration_price'], 2) }}
                                                    </span>
                                                </div>

                                                <div class="flex items-center justify-between gap-3 text-xs">
                                                    <span class="text-slate-400">Renew / year</span>
                                                    <span class="font-medium tabular-nums text-slate-500">
                                                        {{ $currency }} {{ number_format((float) $result['renewal_price'], 2) }}
                                                    </span>
                                                </div>
                                            </div>
                                        @else
                                            <span class="text-xs text-slate-400">
                                                Pricing unavailable
                                            </span>
                                        @endif
                                    @endif

                                    <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                                        @if ($isAvailable)
                                            <span class="inline-flex min-h-9 items-center gap-2 rounded-lg bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                                <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                                Available
                                            </span>
                                        @elseif ($isRegistered)
                                            <span class="inline-flex min-h-9 items-center rounded-lg bg-slate-100 px-3 py-2 text-xs font-medium text-slate-600">
                                                Unavailable
                                            </span>
                                        @else
                                            <span class="inline-flex min-h-9 items-center rounded-lg bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800">
                                                Try again
                                            </span>
                                        @endif

                                        @if ($isAvailable && ($result['pricing_available'] ?? false))
                                            @auth
                                                @if (auth()->user()->hasRole('customer'))
                                                    <form method="POST"
                                                        action="{{ route('customer.cart.domains.store') }}"
                                                        x-data="{ submitting: false }"
                                                        x-on:submit="submitting = true">

                                                        @csrf

                                                        <input type="hidden"
                                                            name="domain"
                                                            value="{{ $result['domain'] }}">

                                                        <button type="submit"
                                                                x-bind:disabled="submitting"
                                                                class="inline-flex min-h-9 items-center justify-center gap-2 rounded-lg bg-[#1b4965] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#153b52] disabled:cursor-wait disabled:opacity-60">

                                                            <svg class="size-4"
                                                                viewBox="0 0 24 24"
                                                                fill="none"
                                                                stroke="currentColor"
                                                                stroke-width="1.8"
                                                                aria-hidden="true">
                                                                <path d="M3 3h2l2.4 12h11.8l2-8H6"/>
                                                                <circle cx="9" cy="20" r="1"/>
                                                                <circle cx="18" cy="20" r="1"/>
                                                            </svg>

                                                            <span x-text="submitting ? 'Adding...' : 'Add to cart'">
                                                                Add to cart
                                                            </span>

                                                        </button>
                                                    </form>
                                                @endif
                                            @else
                                                <a href="{{ route('login') }}"
                                                class="inline-flex min-h-9 items-center justify-center rounded-lg bg-[#1b4965] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#153b52]">
                                                    Login to buy
                                                </a>
                                            @endauth
                                        @endif
                                    </div>

                                </div>
                            </article>
                        @endforeach
                    </div>

                    <p class="mt-5 text-sm leading-6 text-slate-500">
                        Prices are displayed in the selected currency. Registration and renewal prices may differ.
                        Domain availability and pricing can change until registration is completed.
                    </p>
                @else
                    <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center">
                        <h3 class="font-semibold text-slate-900">No results returned</h3>
                        <p class="mt-2 text-sm text-slate-500">
                            Try searching again in a moment.
                        </p>
                    </div>
                @endif
            @elseif ($searchStatus === 'failed')
                <div role="alert" class="rounded-2xl border border-red-200 bg-red-50 p-6">
                    <h3 class="font-semibold text-red-900">Search could not be completed</h3>
                    <p class="mt-2 text-sm text-red-700">
                        {{ $errorMessage !== '' ? $errorMessage : 'Please try searching again.' }}
                    </p>
                </div>
            @endif
        </section>
    @endif

    <section class="border-t border-slate-200 bg-white">
        <div class="mx-auto grid max-w-7xl gap-8 px-5 py-12 sm:grid-cols-3 sm:px-8">
            <div>
                <div class="flex size-10 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path d="M12 3 19 6v5c0 4.5-3 7.5-7 10-4-2.5-7-5.5-7-10V6l7-3Z"></path>
                        <path d="m9 12 2 2 4-4"></path>
                    </svg>
                </div>
                <h3 class="mt-4 font-semibold text-slate-900">Find your perfect name</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">Explore domain options that fit your brand and your next idea.</p>
            </div>

            <div>
                <div class="flex size-10 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="M12 7v5l3 2"></path>
                    </svg>
                </div>
                <h3 class="mt-4 font-semibold text-slate-900">Quick availability checks</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">Check your preferred domain and explore alternative extensions.</p>
            </div>

            <div>
                <div class="flex size-10 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h10"></path>
                    </svg>
                </div>
                <h3 class="mt-4 font-semibold text-slate-900">Domains and hosting</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">Build your online presence with a portal designed to grow with your business.</p>
            </div>
        </div>
    </section>
</div>
