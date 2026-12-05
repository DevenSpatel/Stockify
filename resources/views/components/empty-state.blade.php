@props([
    'heading',
    'description',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-10 text-center']) }}>
    @isset($icon)
        <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-md border border-line bg-surface-subtle text-ink-muted" aria-hidden="true">
            {{ $icon }}
        </div>
    @endisset

    <h3 class="text-sm font-semibold text-ink">{{ $heading }}</h3>
    <p class="mt-1 max-w-md text-sm text-ink-muted">{{ $description }}</p>

    @isset($actions)
        <div class="mt-4 flex flex-wrap items-center justify-center gap-2.5">
            {{ $actions }}
        </div>
    @endisset
</div>
