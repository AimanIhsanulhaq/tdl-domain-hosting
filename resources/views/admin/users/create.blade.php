<x-layouts::app :title="'Add User'">
    <div class="mx-auto w-full max-w-5xl space-y-8">

        {{-- Page heading --}}
        <section>
            <a
                href="{{ route('admin.users.index') }}"
                wire:navigate
                class="inline-flex items-center gap-2 text-sm font-medium text-text-secondary transition hover:text-yale-blue"
            >
                <flux:icon name="arrow-left" class="size-4" />
                Back to User Management
            </a>

            <div class="mt-5 flex items-start gap-4">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl border border-pacific-200 bg-frozen-water/50 text-yale-blue">
                    <flux:icon name="user-plus" class="size-6" />
                </span>

                <div>
                    <div class="mb-2 flex items-center gap-2">
                        <span class="size-2 rounded-full bg-pacific-blue"></span>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-text-secondary">
                            User Management
                        </p>
                    </div>

                    <h1 class="text-2xl font-semibold tracking-tight text-yale-blue sm:text-3xl">
                        Add New User
                    </h1>

                    <p class="mt-2 max-w-2xl text-sm leading-6 text-text-secondary sm:text-base">
                        Create an account and assign the appropriate access level for the Domnex portal.
                    </p>
                </div>
            </div>
        </section>

        {{-- Form layout --}}
        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">

            {{-- Main form --}}
            <section class="overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-card lg:col-span-2">
                <div class="border-b border-border-subtle px-5 py-5 sm:px-7">
                    <h2 class="text-base font-semibold text-text-primary">
                        Account information
                    </h2>
                    <p class="mt-1 text-sm text-text-secondary">
                        Enter the user's details below. All fields are required.
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('admin.users.store') }}"
                    class="space-y-6 p-5 sm:p-7"
                >
                    @csrf

                    {{-- Name --}}
                    <div>
                        <label for="name" class="mb-2 block text-sm font-medium text-text-primary">
                            Full name <span class="text-red-600">*</span>
                        </label>

                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name') }}"
                            autocomplete="name"
                            required
                            maxlength="100"
                            autofocus
                            placeholder="Enter the user's full name"
                            class="w-full rounded-xl border border-border-subtle bg-white px-4 py-3 text-sm text-text-primary outline-none transition placeholder:text-text-muted focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                        />

                        @error('name')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div>
                        <label for="email" class="mb-2 block text-sm font-medium text-text-primary">
                            Email address <span class="text-red-600">*</span>
                        </label>

                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            autocomplete="email"
                            required
                            maxlength="255"
                            placeholder="name@example.com"
                            class="w-full rounded-xl border border-border-subtle bg-white px-4 py-3 text-sm text-text-primary outline-none transition placeholder:text-text-muted focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                        />

                        @error('email')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Role --}}
                    <div>
                        <label for="role" class="mb-2 block text-sm font-medium text-text-primary">
                            Assign role <span class="text-red-600">*</span>
                        </label>

                        <select
                            id="role"
                            name="role"
                            required
                            class="w-full rounded-xl border border-border-subtle bg-white px-4 py-3 text-sm text-text-primary outline-none transition focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                        >
                            <option value="">Select an access role</option>

                            @foreach ($roles as $value => $label)
                                <option value="{{ $value }}" @selected(old('role') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        <p class="mt-2 text-xs leading-5 text-text-secondary">
                            The selected role determines which areas and actions the account can access.
                        </p>

                        @error('role')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="border-t border-border-subtle"></div>

                    {{-- Password --}}
                    <div>
                        <h3 class="text-base font-semibold text-text-primary">
                            Set account password
                        </h3>
                        <p class="mt-1 text-sm leading-6 text-text-secondary">
                            Use a strong password of at least 12 characters.
                        </p>
                    </div>

                    <div>
                        <label for="password" class="mb-2 block text-sm font-medium text-text-primary">
                            Password <span class="text-red-600">*</span>
                        </label>

                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="new-password"
                            required
                            minlength="12"
                            placeholder="At least 12 characters"
                            class="w-full rounded-xl border border-border-subtle bg-white px-4 py-3 text-sm text-text-primary outline-none transition placeholder:text-text-muted focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                        />

                        @error('password')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-2 block text-sm font-medium text-text-primary">
                            Confirm password <span class="text-red-600">*</span>
                        </label>

                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            required
                            minlength="12"
                            placeholder="Enter the same password again"
                            class="w-full rounded-xl border border-border-subtle bg-white px-4 py-3 text-sm text-text-primary outline-none transition placeholder:text-text-muted focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                        />
                    </div>

                    {{-- Form actions --}}
                    <div class="flex flex-col-reverse gap-3 border-t border-border-subtle pt-6 sm:flex-row sm:justify-end">
                        <a
                            href="{{ route('admin.users.index') }}"
                            wire:navigate
                            class="inline-flex items-center justify-center rounded-xl border border-border-subtle px-5 py-3 text-sm font-semibold text-text-secondary transition hover:bg-surface-muted"
                        >
                            Cancel
                        </a>

                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-yale-blue px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-pacific-blue focus:outline-none focus:ring-2 focus:ring-pacific-blue focus:ring-offset-2"
                        >
                            <flux:icon name="user-plus" class="size-4" />
                            Create User
                        </button>
                    </div>
                </form>
            </section>

            {{-- Guidance sidebar --}}
            <aside class="space-y-5">

                <section class="rounded-2xl border border-sky-200 bg-gradient-to-br from-sky-50 to-white p-5 sm:p-6">
                    <span class="flex size-11 items-center justify-center rounded-xl border border-sky-100 bg-white text-sky-700 shadow-sm">
                        <flux:icon name="shield-check" class="size-5" />
                    </span>

                    <h2 class="mt-4 text-sm font-semibold text-sky-800">
                        Security First
                    </h2>

                    <p class="mt-2 text-sm leading-6 text-text-secondary">
                        Assign only the access level required for the user's responsibilities. Privileged access should remain restricted.
                    </p>
                </section>

                <section class="rounded-2xl border border-border-subtle bg-white p-5 shadow-card sm:p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-frozen-water/50 text-yale-blue">
                            <flux:icon name="envelope" class="size-5" />
                        </span>

                        <h2 class="text-sm font-semibold text-text-primary">
                            Email verification
                        </h2>
                    </div>

                    <p class="mt-3 text-sm leading-6 text-text-secondary">
                        New accounts start with an unverified email address. Verification should be completed before the user accesses protected areas.
                    </p>
                </section>

                <section class="rounded-2xl border border-border-subtle bg-white p-5 shadow-card sm:p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                            <flux:icon name="information-circle" class="size-5" />
                        </span>

                        <h2 class="text-sm font-semibold text-text-primary">
                            Before you create
                        </h2>
                    </div>

                    <ul class="mt-3 space-y-2 text-sm leading-6 text-text-secondary">
                        <li class="flex gap-2">
                            <flux:icon name="check" class="mt-1 size-4 shrink-0 text-emerald-600" />
                            Use a unique email address.
                        </li>
                        <li class="flex gap-2">
                            <flux:icon name="check" class="mt-1 size-4 shrink-0 text-emerald-600" />
                            Confirm the role is appropriate.
                        </li>
                        <li class="flex gap-2">
                            <flux:icon name="check" class="mt-1 size-4 shrink-0 text-emerald-600" />
                            Use a strong, private password.
                        </li>
                    </ul>
                </section>

            </aside>
        </div>
    </div>
</x-layouts::app>
