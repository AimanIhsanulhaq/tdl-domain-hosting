<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>DOMNEX — Find Your Perfect Domain</title>

    <meta
        name="description"
        content="Find the perfect domain for your business, brand, or next big idea with DOMNEX."
    >

    <link rel="icon" href="/favicon.ico" sizes="any">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-white antialiased">
    <header class="border-b border-slate-200 bg-white">
        <nav class="mx-auto flex max-w-7xl items-center justify-between px-5 py-5 sm:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-3" aria-label="DOMNEX home">
                <span class="flex size-10 items-center justify-center rounded-xl bg-sky-700 text-lg font-bold text-white">
                    D
                </span>

                <span class="text-xl font-bold tracking-tight text-slate-950">
                    DOM<span class="text-sky-700">NEX</span>
                </span>
            </a>

            <div class="flex items-center gap-3 sm:gap-5">
                @auth
                    <x-cart-link />
                    <a
                        href="{{ route('dashboard') }}"
                        class="rounded-lg bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-800"
                    >
                        Dashboard
                    </a>
                @else
                    @if (Route::has('login'))
                        <a
                            href="{{ route('login') }}"
                            class="text-sm font-medium text-slate-600 transition hover:text-sky-700"
                        >
                            Log in
                        </a>
                    @endif

                    @if (Route::has('register'))
                        <a
                            href="{{ route('register') }}"
                            class="rounded-lg bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-800"
                        >
                            Get started
                        </a>
                    @endif
                @endauth
            </div>
        </nav>
    </header>

    <main>
        <livewire:domain-search />
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-5 py-7 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <p>&copy; {{ date('Y') }} DOMNEX. All rights reserved.</p>
            <p>Domains and hosting, made simpler.</p>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
