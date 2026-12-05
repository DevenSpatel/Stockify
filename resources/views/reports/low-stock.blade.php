@extends('layouts.app')

@section('title', 'Low Stock Report')
@section('breadcrumb', 'Reports / Low Stock')

@section('content')
    <x-page-header
        title="Low Stock Report"
        description="Products whose on-hand quantity is at or below their configured reorder threshold, distinguishing zero-stock SKUs."
    >
        <x-slot:actions>
            <a
                href="{{ route('stock-in.index') }}"
                class="inline-flex items-center rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover"
            >
                Stock In
            </a>
        </x-slot:actions>
    </x-page-header>

    <section aria-labelledby="low-stock-report-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        @include('reports._nav')

        <div class="grid grid-cols-1 gap-px border-b border-line bg-line sm:grid-cols-3">
            <div class="bg-surface-subtle px-5 py-3.5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Total Alerting SKUs</p>
                <p class="mt-1 font-mono text-lg font-semibold text-ink">{{ number_format($summary['total_alerting']) }}</p>
            </div>
            <div class="bg-surface-subtle px-5 py-3.5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Low Stock (&gt; 0 &le; Threshold)</p>
                <p class="mt-1 font-mono text-lg font-semibold {{ $summary['low_stock_count'] > 0 ? 'text-warning' : 'text-ink' }}">
                    {{ number_format($summary['low_stock_count']) }}
                </p>
            </div>
            <div class="bg-surface-subtle px-5 py-3.5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Out of Stock (0 Units)</p>
                <p class="mt-1 font-mono text-lg font-semibold {{ $summary['out_of_stock_count'] > 0 ? 'text-danger' : 'text-ink' }}">
                    {{ number_format($summary['out_of_stock_count']) }}
                </p>
            </div>
        </div>

        @include('reports._filters', [
            'action' => route('reports.low-stock'),
            'filters' => $filters,
            'hasFilters' => $hasFilters,
            'productOptions' => $productOptions,
            'categories' => $categories,
            'suppliers' => $suppliers,
            'showStockStatus' => true,
            'stockStatusOptions' => [
                'all' => 'At or Below Threshold',
                'low_stock' => 'Low Stock Only (> 0)',
                'out_of_stock' => 'Out of Stock Only (0)',
            ],
        ])

        @if ($products->isEmpty())
            <x-empty-state
                :heading="$hasFilters ? 'No matching low-stock products' : 'No products require replenishment'"
                :description="$hasFilters ? 'No alerting products matched your selected filters.' : 'All catalog products are currently above their configured reorder thresholds.'"
            >
                @if ($hasFilters)
                    <x-slot:actions>
                        <a
                            href="{{ route('reports.low-stock') }}"
                            class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink hover:bg-surface-subtle"
                        >
                            Reset Filters
                        </a>
                    </x-slot:actions>
                @endif
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-surface-subtle text-xs font-medium uppercase tracking-wider text-ink-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3">Product</th>
                            <th scope="col" class="px-5 py-3">SKU</th>
                            <th scope="col" class="px-5 py-3">Category</th>
                            <th scope="col" class="px-5 py-3">Supplier</th>
                            <th scope="col" class="px-5 py-3 text-right">Current Qty</th>
                            <th scope="col" class="px-5 py-3 text-right">Threshold</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($products as $product)
                            <tr class="transition-colors duration-150 hover:bg-surface-subtle/70">
                                <td class="px-5 py-3.5 font-medium text-ink">
                                    <a href="{{ route('products.show', $product) }}" class="hover:text-accent hover:underline">
                                        {{ $product->name }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-ink-muted">
                                    {{ $product->sku }}
                                </td>
                                <td class="px-5 py-3.5 text-xs text-ink-muted">
                                    {{ $product->category?->name ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-xs text-ink-muted">
                                    {{ $product->supplier?->name ?? '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs font-semibold {{ $product->isOutOfStock() ? 'text-danger' : 'text-warning' }}">
                                    {{ number_format($product->quantity) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs text-ink-muted">
                                    {{ number_format($product->low_stock_threshold) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <x-stock-status-label :product="$product" />
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <a
                                        href="{{ route('stock-in.index', ['product_id' => $product->id]) }}"
                                        class="rounded-md border border-accent-border bg-accent-soft px-2.5 py-1 text-xs font-medium text-accent transition-colors duration-150 hover:bg-accent hover:text-white"
                                    >
                                        Restock
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($products->hasPages())
                <div class="border-t border-line bg-surface px-5 py-3.5">
                    {{ $products->links() }}
                </div>
            @endif
        @endif
    </section>
@endsection
