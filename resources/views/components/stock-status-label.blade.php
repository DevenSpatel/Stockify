@props([
    'product',
])

@php
    $isOutOfStock = $product->isOutOfStock();
    $isLowStock = $product->isLowStock();
@endphp

<span
    {{ $attributes->class([
        'inline-flex items-center rounded border px-2 py-0.5 font-mono text-[11px] font-medium uppercase tracking-wide',
        'border-danger-border bg-danger-soft text-danger' => $isOutOfStock,
        'border-warning-border bg-warning-soft text-warning' => $isLowStock,
        'border-accent-border bg-accent-soft text-accent' => ! $isOutOfStock && ! $isLowStock,
    ]) }}
>
    {{ $product->stockStatusLabel() }}
</span>
