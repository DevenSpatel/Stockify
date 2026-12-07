@extends('layouts.app')

@section('title', 'Inventory Report')
@section('breadcrumb', 'Reports / Inventory')

@section('content')
    <x-page-header
        title="Inventory Report"
        description="Current on-hand quantities, pricing, and inventory purchase valuation across the product catalog."
    >
        <x-slot:actions>
            <a
                href="{{ route('reports.inventory.export', array_merge(request()->query(), ['format' => 'csv'])) }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Export CSV
            </a>
            <a
                href="{{ route('reports.inventory.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}"
                class="inline-flex items-center rounded-md border border-accent-border bg-accent-soft px-3.5 py-2 text-sm font-medium text-accent transition-colors duration-150 hover:bg-accent hover:text-white"
            >
                Export Excel
            </a>
            <a
                href="{{ route('reports.valuation') }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Valuation Report
            </a>
            <a
                href="{{ route('products.index') }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Products
            </a>
        </x-slot:actions>
    </x-page-header>

    <section aria-labelledby="inventory-report-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        @include('reports._nav')

        <div class="grid grid-cols-1 gap-px border-b border-line bg-line sm:grid-cols-3">
            <div class="bg-surface-subtle px-5 py-3.5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Matching SKUs</p>
                <p class="mt-1 font-mono text-lg font-semibold text-ink">{{ number_format($summary['total_skus']) }}</p>
            </div>
            <div class="bg-surface-subtle px-5 py-3.5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Total Units on Hand</p>
                <p class="mt-1 font-mono text-lg font-semibold text-ink">{{ number_format($summary['total_units']) }}</p>
            </div>
            <div class="bg-surface-subtle px-5 py-3.5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Inventory Purchase Value</p>
                <p class="mt-1 font-mono text-lg font-semibold text-ink">{{ \App\Support\Currency::format($summary['total_purchase_value']) }}</p>
            </div>
        </div>

        @include('reports._filters', [
            'action' => route('reports.inventory'),
            'filters' => $filters,
            'hasFilters' => $hasFilters,
            'productOptions' => $productOptions,
            'categories' => $categories,
            'suppliers' => $suppliers,
        ])

        @if ($products->isEmpty())
            <x-empty-state
                :heading="$hasFilters ? 'No matching inventory records' : 'No products in catalog'"
                :description="$hasFilters ? 'No products matched your selected filters. Try resetting filters to view all items.' : 'Add products to generate inventory balances.'"
            >
                @if ($hasFilters)
                    <x-slot:actions>
                        <a
                            href="{{ route('reports.inventory') }}"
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
                            <th scope="col" class="px-5 py-3 text-right">Quantity</th>
                            <th scope="col" class="px-5 py-3 text-right">Purchase Price</th>
                            <th scope="col" class="px-5 py-3 text-right">Selling Price</th>
                            <th scope="col" class="px-5 py-3 text-right">Purchase Value</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($products as $product)
                            @php
                                $purchaseValue = (float) $product->quantity * (float) $product->purchase_price;
                            @endphp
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
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs text-ink">
                                    {{ number_format($product->quantity) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs text-ink-muted">
                                    {{ \App\Support\Currency::format($product->purchase_price) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs text-ink-muted">
                                    {{ \App\Support\Currency::format($product->selling_price) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs font-medium text-ink">
                                    {{ \App\Support\Currency::format($purchaseValue) }}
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
