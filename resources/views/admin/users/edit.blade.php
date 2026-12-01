
<x-layouts::app :title="'Edit User'">
    <div class="mx-auto w-full max-w-5xl space-y-8">

        <section>
            <a href="{{ route('admin.users.show', $user) }}" wire:navigate
                class="inline-flex items-center gap-2 text-sm font-medium text-text-secondary transition hover:text-yale-blue">
                <flux:icon name="arrow-left" class="size-4" />
                Back to User Details
            </a>

            <div class="mt-5 flex items-start gap-4">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl border border-pacific-200 bg-frozen-water/50 text-yale-blue">
                    <flux:icon name="user-circle" class="size-6" />
                </span>

                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-[0.16em] text-text-secondary">
                        User Management
                    </p>
                    <h1 class="text-2xl font-semibold tracking-tight text-yale-blue sm:text-3xl">
                        Edit User
                    </h1>
                    <p class="mt-2 text-sm leading-6 text-text-secondary">
                        Update account details and permitted access.
                    </p>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
            <section class="overflow-hidden rounded-2xl border border-border-subtle bg-white shadow-card lg:col-span-2">
                <div class="border-b border-border-subtle px-5 py-5 sm:px-7">
                    <h2 class="text-base font-semibold text-text-primary">Account information</h2>
                    <p class="mt-1 text-sm text-text-secondary">
                        Changes will be validated before they are saved.
                    </p>
                </div>

                <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-6 p-5 sm:p-7">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="mb-2 block text-sm font-medium text-text-primary">
                            Full name <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name', $user->name) }}"
                            autocomplete="name"
                            maxlength="100"
                            required
                            class="w-full rounded-xl border border-border-subtle bg-white px-4 py-3 text-sm text-text-primary outline-none transition focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                        />
                        @error('name')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="mb-2 block text-sm font-medium text-text-primary">
                            Email address <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email', $user->email) }}"
                            autocomplete="email"
                            maxlength="255"
                            required
                            class="w-full rounded-xl border border-border-subtle bg-white px-4 py-3 text-sm text-text-primary outline-none transition focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                        />
                        @error('email')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <p class="mt-2 text-xs leading-5 text-text-secondary">
                            Changing the email address resets email verification until the new address is verified.
                        </p>
                    </div>

                    <div>
                        <label for="role" class="mb-2 block text-sm font-medium text-text-primary">
                            Assigned role <span class="text-red-600">*</span>
                        </label>
                        <select
                            id="role"
                            name="role"
                            required
                            class="w-full rounded-xl border border-border-subtle bg-white px-4 py-3 text-sm text-text-primary outline-none transition focus:border-pacific-blue focus:ring-2 focus:ring-pacific-blue/15"
                        >
                            <option value="">Select a role</option>
                            @foreach ($roles as $value => $label)
                                <option value="{{ $value }}" @selected(old('role', $user->roles->first()?->name) === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('role')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <p class="mt-2 text-xs leading-5 text-text-secondary">
                            Only roles permitted for your account are available.
                        </p>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-border-subtle pt-6 sm:flex-row sm:justify-end">
                        <a href="{{ route('admin.users.show', $user) }}" wire:navigate
                            class="inline-flex items-center justify-center rounded-xl border border-border-subtle px-5 py-3 text-sm font-semibold text-text-secondary transition hover:bg-surface-muted">
                            Cancel
                        </a>

                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-yale-blue px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-pacific-blue focus:outline-none focus:ring-2 focus:ring-pacific-blue focus:ring-offset-2">
                            <flux:icon name="check" class="size-4" />
                            Save Changes
                        </button>
                    </div>
                </form>
            </section>

            <aside class="space-y-5">
                <section class="rounded-2xl border border-sky-200 bg-gradient-to-br from-sky-50 to-white p-5 sm:p-6">
                    <span class="flex size-11 items-center justify-center rounded-xl border border-sky-100 bg-white text-sky-700 shadow-sm">
                        <flux:icon name="shield-check" class="size-5" />
                    </span>
                    <h2 class="mt-4 text-sm font-semibold text-sky-800">Protected account</h2>
                    <p class="mt-2 text-sm leading-6 text-text-secondary">
                        Role changes are checked on the server. Super Admin accounts are protected from this editing workflow.
                    </p>
                </section>

                <section class="rounded-2xl border border-border-subtle bg-white p-5 shadow-card sm:p-6">
                    <h2 class="text-sm font-semibold text-text-primary">Account summary</h2>
                    <div class="mt-4 space-y-4">
                        <div>
                            <p class="text-xs text-text-secondary">User ID</p>
                            <p class="mt-1 text-sm font-semibold text-text-primary">#{{ $user->id }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-text-secondary">Member since</p>
                            <p class="mt-1 text-sm font-medium text-text-primary">
                                {{ $user->created_at?->format('M d, Y') ?? '—' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-text-secondary">Email verification</p>
                            <p class="mt-1 text-sm font-medium {{ $user->email_verified_at ? 'text-emerald-700' : 'text-amber-700' }}">
                                {{ $user->email_verified_at ? 'Verified' : 'Pending verification' }}
                            </p>
                        </div>
                    </div>
                </section>
            </aside>
        </div>
    </div>
</x-layouts::app>
