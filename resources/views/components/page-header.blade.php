@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-3 border-b border-line pb-5 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="space-y-1">
        <h1 class="text-xl font-semibold tracking-tight text-ink sm:text-2xl">{{ $title }}</h1>
        @if ($description)
            <p class="max-w-2xl text-sm text-ink-muted">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap shrink-0 items-center gap-2.5">
            {{ $actions }}
        </div>
    @endisset
</div>
