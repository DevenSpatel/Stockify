@props([
    'href',
    'active' => false,
])

<a
    href="{{ $href }}"
    @if ($active) aria-current="page" @endif
    {{ $attributes->class([
        'group flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors duration-150',
        'bg-sidebar-active text-sidebar-ink border-l-2 border-accent pl-[10px]' => $active,
        'text-sidebar-muted hover:bg-sidebar-hover hover:text-sidebar-ink' => ! $active,
    ]) }}
>
    @isset($icon)
        <span class="shrink-0 {{ $active ? 'text-sidebar-ink' : 'text-sidebar-muted group-hover:text-sidebar-ink' }}" aria-hidden="true">
            {{ $icon }}
        </span>
    @endisset
    <span class="truncate">{{ $slot }}</span>
</a>
