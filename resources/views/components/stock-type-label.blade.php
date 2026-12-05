@props([
    'type',
])

@php
    $isStockIn = $type === \App\StockTransactionType::StockIn || $type === 'stock_in';
@endphp

<span
    {{ $attributes->class([
        'inline-flex items-center rounded border px-2 py-0.5 font-mono text-[11px] font-medium uppercase tracking-wide',
        'border-accent-border bg-accent-soft text-accent' => $isStockIn,
        'border-danger-border bg-danger-soft text-danger' => ! $isStockIn,
    ]) }}
>
    {{ $isStockIn ? 'Stock In' : 'Stock Out' }}
</span>
