@extends(auth()->user()?->is_admin ? 'layouts.app' : 'layouts.guest')

@section('title', 'Record Not Found')
@section('breadcrumb', 'Not Found')

@section('content')
    <div class="rounded-lg border border-line bg-surface p-8 text-center">
        <p class="font-mono text-xs font-medium uppercase tracking-wider text-ink-subtle">404 &middot; Not Found</p>
        <h1 class="mt-2 text-lg font-semibold text-ink">The requested record could not be found</h1>
        <p class="mx-auto mt-1.5 max-w-md text-sm text-ink-muted">
            The page or record you requested may have been removed or the URL may be incorrect.
        </p>

        <div class="mt-6 flex flex-wrap items-center justify-center gap-2.5">
            @if (auth()->user()?->is_admin)
                <a
                    href="{{ route('dashboard') }}"
                    class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover"
                >
                    Back to Overview
                </a>
                <a
                    href="{{ route('products.index') }}"
                    class="rounded-md border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                >
                    Products
                </a>
                <a
                    href="{{ route('categories.index') }}"
                    class="rounded-md border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                >
                    Categories
                </a>
                <a
                    href="{{ route('suppliers.index') }}"
                    class="rounded-md border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                >
                    Suppliers
                </a>
            @else
                <a
                    href="{{ route('login') }}"
                    class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover"
                >
                    Go to Sign In
                </a>
            @endif
        </div>
    </div>
@endsection
