@extends('layouts.app')

@section('title', 'Settings')
@section('breadcrumb', 'Administration / Settings')

@section('content')
    <x-page-header
        title="Settings"
        description="Manage the single-administrator account credentials and inspect workspace defaults."
    >
        <x-slot:actions>
            <a
                href="{{ route('dashboard') }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Back to Overview
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Administrator Profile --}}
        <section aria-labelledby="profile-settings-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
            <div class="border-b border-line px-5 py-4">
                <h2 id="profile-settings-heading" class="text-sm font-semibold text-ink">Administrator Profile</h2>
                <p class="text-xs text-ink-muted">Update the display name and sign-in email for the single Stockify administrator.</p>
            </div>

            <form method="POST" action="{{ route('settings.profile.update') }}" class="space-y-4 p-5" novalidate>
                @csrf
                @method('PUT')

                <x-form-errors />

                <div>
                    <label for="settings-name" class="block text-sm font-medium text-ink">
                        Display Name <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="settings-name"
                        name="name"
                        type="text"
                        value="{{ old('name', $admin->name) }}"
                        required
                        maxlength="255"
                        class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('name') ? 'border-danger' : 'border-line-strong' }}"
                    >
                    @error('name')
                        <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="settings-email" class="block text-sm font-medium text-ink">
                        Administrator Email <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="settings-email"
                        name="email"
                        type="email"
                        value="{{ old('email', $admin->email) }}"
                        required
                        maxlength="255"
                        class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('email') ? 'border-danger' : 'border-line-strong' }}"
                    >
                    @error('email')
                        <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end border-t border-line pt-4">
                    <button
                        type="submit"
                        class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-1"
                    >
                        Save Profile
                    </button>
                </div>
            </form>
        </section>

        {{-- Password Update --}}
        <section aria-labelledby="password-settings-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
            <div class="border-b border-line px-5 py-4">
                <h2 id="password-settings-heading" class="text-sm font-semibold text-ink">Change Password</h2>
                <p class="text-xs text-ink-muted">Verify your current password before setting a new administrator password.</p>
            </div>

            <form method="POST" action="{{ route('settings.password.update') }}" class="space-y-4 p-5" novalidate>
                @csrf
                @method('PUT')

                @if ($errors->passwordUpdate->any())
                    <div role="alert" class="rounded-md border border-danger-border bg-danger-soft px-4 py-3 text-sm text-danger">
                        <p class="font-medium">Unable to update password.</p>
                        <ul class="mt-1.5 list-disc space-y-0.5 pl-4 text-xs">
                            @foreach ($errors->passwordUpdate->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <label for="current_password" class="block text-sm font-medium text-ink">
                        Current Password <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="current_password"
                        name="current_password"
                        type="password"
                        required
                        autocomplete="current-password"
                        class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->passwordUpdate->has('current_password') ? 'border-danger' : 'border-line-strong' }}"
                    >
                    @error('current_password', 'passwordUpdate')
                        <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="new_password" class="block text-sm font-medium text-ink">
                        New Password <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="new_password"
                        name="password"
                        type="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->passwordUpdate->has('password') ? 'border-danger' : 'border-line-strong' }}"
                    >
                    @error('password', 'passwordUpdate')
                        <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-ink">
                        Confirm New Password <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        class="mt-1.5 block w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                    >
                </div>

                <div class="flex justify-end border-t border-line pt-4">
                    <button
                        type="submit"
                        class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-1"
                    >
                        Update Password
                    </button>
                </div>
            </form>
        </section>
    </div>

    {{-- Workspace Configuration Summary --}}
    <section aria-labelledby="workspace-config-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        <div class="border-b border-line px-5 py-4">
            <h2 id="workspace-config-heading" class="text-sm font-semibold text-ink">Workspace Configuration Summary</h2>
            <p class="text-xs text-ink-muted">Active local runtime defaults and single-administrator provisioning details.</p>
        </div>

        <dl class="grid grid-cols-1 divide-y divide-line sm:grid-cols-3 sm:divide-y-0">
            <div class="border-line px-5 py-4 sm:border-r sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Application</dt>
                <dd class="mt-1 text-sm font-medium text-ink">{{ $systemSummary['app_name'] }} ({{ $systemSummary['environment'] }})</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-r sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Timezone</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ $systemSummary['timezone'] }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Default Low-Stock Threshold</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ $systemSummary['default_low_stock_threshold'] }} units</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-r">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Database Driver</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ $systemSummary['database_driver'] }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-r">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Session Driver</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ $systemSummary['session_driver'] }} ({{ $systemSummary['session_lifetime'] }} min)</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">CLI Provisioning</dt>
                <dd class="mt-1 font-mono text-xs text-ink">php artisan stockify:admin</dd>
            </div>
        </dl>
    </section>
@endsection
