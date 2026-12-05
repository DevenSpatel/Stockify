@props([
    'variant' => 'dark',
    'subtitle' => null,
])

@php
    $textClass = $variant === 'light' ? 'text-sidebar-ink' : 'text-ink';
    $subtextClass = $variant === 'light' ? 'text-sidebar-muted' : 'text-ink-muted';
    $boxClass = $variant === 'light'
        ? 'bg-accent text-white'
        : 'bg-sidebar text-white';
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md {{ $boxClass }}" aria-hidden="true">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
            <path d="m3.3 7 8.7 5 8.7-5" />
            <path d="M12 22V12" />
        </svg>
    </span>
    <span class="flex flex-col leading-tight">
        <span class="text-[15px] font-semibold tracking-tight {{ $textClass }}">Stockify</span>
        @if ($subtitle)
            <span class="text-[11px] font-normal {{ $subtextClass }}">{{ $subtitle }}</span>
        @endif
    </span>
</div>
