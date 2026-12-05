@if (session('status'))
    <div
        role="status"
        class="flex items-start justify-between gap-3 rounded-md border border-accent-border bg-accent-soft px-4 py-3 text-sm text-accent"
    >
        <span>{{ session('status') }}</span>
    </div>
@endif

@if (session('error'))
    <div
        role="alert"
        class="flex items-start justify-between gap-3 rounded-md border border-danger-border bg-danger-soft px-4 py-3 text-sm text-danger"
    >
        <span>{{ session('error') }}</span>
    </div>
@endif
