@extends('layouts.guest')

@section('title', 'Administrator Sign In')

@section('content')
    <div class="mb-6 flex justify-center">
        <x-brand-mark variant="dark" subtitle="Inventory Management" />
    </div>

    <div class="rounded-lg border border-line bg-surface p-6 shadow-xs sm:p-7">
        <div class="mb-6 border-b border-line pb-4">
            <h1 class="text-lg font-semibold tracking-tight text-ink">Administrator Sign In</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Enter your administrator credentials to access the Stockify workspace.
            </p>
        </div>

        @if ($errors->any())
            <div
                role="alert"
                class="mb-5 rounded-md border border-danger-border bg-danger-soft px-3.5 py-2.5 text-sm text-danger"
            >
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4" novalidate>
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-ink">
                    Email address
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="admin@stockify.local"
                    class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('email') ? 'border-danger' : 'border-line-strong' }}"
                >
                @error('email')
                    <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-ink">
                    Password
                </label>
                <div class="relative mt-1.5">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="Enter password"
                        class="block w-full rounded-md border bg-surface py-2 pr-10 pl-3 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('password') ? 'border-danger' : 'border-line-strong' }}"
                    >
                    <button
                        type="button"
                        data-password-toggle="password"
                        aria-pressed="false"
                        aria-label="Show password"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-ink-muted transition-colors duration-150 hover:text-ink focus:outline-none"
                    >
                        <svg data-icon-show class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        <svg data-icon-hide class="hidden h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49" />
                            <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242" />
                            <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143" />
                            <path d="m2 2 20 20" />
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between pt-0.5">
                <label for="remember" class="inline-flex items-center gap-2 text-sm text-ink-muted select-none">
                    <input
                        id="remember"
                        name="remember"
                        type="checkbox"
                        value="1"
                        {{ old('remember') ? 'checked' : '' }}
                        class="h-4 w-4 rounded-sm border-line-strong text-accent focus:ring-2 focus:ring-accent/25"
                    >
                    <span>Keep me signed in</span>
                </label>
            </div>

            <button
                type="submit"
                class="mt-2 flex w-full items-center justify-center rounded-md bg-accent px-4 py-2.5 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-2"
            >
                Sign in to Stockify
            </button>
        </form>
    </div>

    <p class="mt-4 text-center text-xs text-ink-subtle">
        Single-administrator inventory workspace. Public registration is disabled.
    </p>
@endsection
