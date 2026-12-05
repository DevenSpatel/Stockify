@if ($errors->any())
    <div
        role="alert"
        class="mb-5 rounded-md border border-danger-border bg-danger-soft px-4 py-3 text-sm text-danger"
    >
        <p class="font-medium">Please review the highlighted fields below.</p>
        <ul class="mt-1.5 list-disc space-y-0.5 pl-4 text-xs">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
