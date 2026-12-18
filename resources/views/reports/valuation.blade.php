@extends('layouts.app')

@section('title', 'Inventory Valuation Report')
@section('breadcrumb', 'Reports / Inventory Valuation')

@section('content')
    <x-page-header
        title="Inventory Valuation Report"
        description="Estimated current inventory value based on on-hand quantities multiplied by catalog purchase and selling prices."
    >
        <x-slot:actions>
            <form method="POST" action="{{ route('reports.valuation.export') }}" data-disable-on-submit>
                @csrf
                @foreach (['search', 'product_id', 'category_id', 'supplier_id', 'stock_status'] as $filterKey)
                    @if (($filters[$filterKey] ?? null) !== null && $filters[$filterKey] !== '')
                        <input type="hidden" name="{{ $filterKey }}" value="{{ $filters[$filterKey] }}">
                    @endif
                @endforeach
                <button
                    type="submit"
                    data-submit-button
                    class="inline-flex items-center rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover"
                >
                    Export PDF
                </button>
            </form>
            <a
                href="{{ route('reports.inventory') }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Inventory Report
            </a>
        </x-slot:actions>
    </x-page-header>

    <section aria-label="Inventory Valuation Report" class="overflow-hidden rounded-lg border border-line bg-surface">
        @include('reports._nav')

        <div class="grid grid-cols-1 gap-px border-b border-line bg-line sm:grid-cols-2 lg:grid-cols-4">
            <div class="bg-surface-subtle px-5 py-4">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Total Inventory Purchase Value</p>
                <p class="mt-1.5 font-mono text-xl font-semibold text-ink">{{ \App\Support\Currency::format($summary['total_purchase_value']) }}</p>
                <p class="mt-0.5 text-xs text-ink-subtle">Estimated cost basis of current stock</p>
            </div>
            <div class="bg-surface-subtle px-5 py-4">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Total Potential Selling Value</p>
                <p class="mt-1.5 font-mono text-xl font-semibold text-accent">{{ \App\Support\Currency::format($summary['total_selling_value']) }}</p>
                <p class="mt-0.5 text-xs text-ink-subtle">Estimated catalog value at selling price</p>
            </div>
            <div class="bg-surface-subtle px-5 py-4">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Total Units Valued</p>
                <p class="mt-1.5 font-mono text-xl font-semibold text-ink">{{ number_format($summary['total_units']) }}</p>
                <p class="mt-0.5 text-xs text-ink-subtle">{{ number_format($summary['in_stock_skus']) }} stocked SKUs</p>
            </div>
            <div class="bg-surface-subtle px-5 py-4">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Zero-Stock SKUs</p>
                <p class="mt-1.5 font-mono text-xl font-semibold text-ink">{{ number_format($summary['zero_stock_skus']) }}</p>
                <p class="mt-0.5 text-xs text-ink-subtle">Valued at {{ \App\Support\Currency::format(0) }} (0 units on hand)</p>
            </div>
        </div>

        <div class="border-b border-line bg-surface px-5 py-4">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Calculation Methodology</h2>
            <p class="mt-1.5 text-xs leading-relaxed text-ink-muted">
                <strong class="font-medium text-ink">Total Inventory Purchase Value</strong> is computed as the sum of
                <span class="font-mono text-ink">(Current Product Quantity &times; Purchase Price)</span> across matching catalog products.
                <strong class="font-medium text-ink">Total Potential Selling Value</strong> is computed as the sum of
                <span class="font-mono text-ink">(Current Product Quantity &times; Selling Price)</span>.
                Products with zero on-hand quantity contribute <span class="font-mono text-ink">{{ \App\Support\Currency::format(0) }}</span> to both totals.
                These figures represent the current estimated valuation of stock on hand, <strong class="font-medium text-ink">not</strong> actual sales revenue or realized profit.
            </p>
        </div>

        @include('reports._filters', [
            'action' => route('reports.valuation'),
            'filters' => $filters,
            'hasFilters' => $hasFilters,
            'productOptions' => $productOptions,
            'categories' => $categories,
            'suppliers' => $suppliers,
            'showStockStatus' => true,
            'stockStatusOptions' => [
                'all' => 'All Products (Include Zero Qty)',
                'in_stock' => 'In Stock Only (> 0)',
                'low_stock' => 'Low Stock Only',
                'out_of_stock' => 'Zero Stock Only (0)',
            ],
        ])

        @if ($categoryBreakdown->isNotEmpty())
            <div class="border-b border-line p-5">
                <h2 class="mb-3 text-xs font-semibold uppercase tracking-wider text-ink-muted">Valuation by Category</h2>
                <div class="overflow-x-auto rounded-md border border-line">
                    <table class="min-w-full divide-y divide-line text-left text-xs">
                        <thead class="bg-surface-subtle font-medium uppercase tracking-wider text-ink-muted">
                            <tr>
                                <th scope="col" class="px-4 py-2.5">Category</th>
                                <th scope="col" class="px-4 py-2.5 text-right">SKUs</th>
                                <th scope="col" class="px-4 py-2.5 text-right">Units</th>
                                <th scope="col" class="px-4 py-2.5 text-right">Purchase Value</th>
                                <th scope="col" class="px-4 py-2.5 text-right">Potential Selling Value</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line bg-surface">
                            @foreach ($categoryBreakdown as $categoryRow)
                                <tr>
                                    <td class="px-4 py-2.5 font-medium text-ink">{{ $categoryRow->name }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono text-ink-muted">{{ number_format($categoryRow->sku_count) }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono text-ink">{{ number_format($categoryRow->total_units) }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono text-ink">{{ \App\Support\Currency::format($categoryRow->purchase_value) }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono font-medium text-accent">{{ \App\Support\Currency::format($categoryRow->selling_value) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if ($products->isEmpty())
            <x-empty-state
                :heading="$hasFilters ? 'No matching valuation records' : 'No products available for valuation'"
                :description="$hasFilters ? 'No products matched your selected filters.' : 'Add products to compute inventory valuation.'"
            >
                @if ($hasFilters)
                    <x-slot:actions>
                        <a
                            href="{{ route('reports.valuation') }}"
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
                            <th scope="col" class="px-5 py-3 text-right">Qty</th>
                            <th scope="col" class="px-5 py-3 text-right">Purchase Price</th>
                            <th scope="col" class="px-5 py-3 text-right">Selling Price</th>
                            <th scope="col" class="px-5 py-3 text-right">Inventory Purchase Value</th>
                            <th scope="col" class="px-5 py-3 text-right">Potential Selling Value</th>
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
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs {{ $product->isOutOfStock() ? 'text-ink-subtle' : 'text-ink' }}">
                                    {{ number_format($product->quantity) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs text-ink-muted">
                                    {{ \App\Support\Currency::format($product->purchase_price) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs text-ink-muted">
                                    {{ \App\Support\Currency::format($product->selling_price) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs font-medium text-ink">
                                    {{ \App\Support\Currency::format($product->purchaseValue()) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs font-medium text-accent">
                                    {{ \App\Support\Currency::format($product->sellingValue()) }}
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

    @if ($valuationExports->isNotEmpty())
        <section aria-label="Queued Valuation PDF Exports" class="overflow-hidden rounded-lg border border-line bg-surface">
            <div class="flex flex-col gap-1 border-b border-line bg-surface-subtle px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-ink">Queued Valuation PDF Exports</h2>
                    <p class="text-xs text-ink-muted">Generated PDF files are stored privately and remain accessible only to your administrator account.</p>
                </div>
                <span class="font-mono text-xs text-ink-subtle">Latest {{ $valuationExports->count() }} {{ \Illuminate\Support\Str::plural('request', $valuationExports->count()) }}</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-surface-subtle text-xs font-medium uppercase tracking-wider text-ink-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3">Requested</th>
                            <th scope="col" class="px-5 py-3">Scope / Filters</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($valuationExports as $export)
                            @php
                                $statusClasses = match ($export->status) {
                                    \App\ValuationExportStatus::Completed => 'border-accent-border bg-accent-soft text-accent',
                                    \App\ValuationExportStatus::Processing => 'border-warning-border bg-warning-soft text-warning',
                                    \App\ValuationExportStatus::Failed => 'border-danger-border bg-danger-soft text-danger',
                                    \App\ValuationExportStatus::Pending => 'border-line bg-surface-subtle text-ink-muted',
                                };
                                $isPolling = ! $export->status->isTerminal();
                                $filterLabels = $export->getAttribute('filter_labels') ?? [];
                            @endphp
                            <tr
                                data-valuation-export-row
                                data-export-uuid="{{ $export->uuid }}"
                                data-export-status="{{ $export->status->value }}"
                                @if ($isPolling) data-status-url="{{ route('reports.valuation.exports.show', $export) }}" @endif
                                class="transition-colors duration-150 hover:bg-surface-subtle/70"
                            >
                                <td class="whitespace-nowrap px-5 py-3.5 text-xs text-ink">
                                    <div class="font-medium">{{ $export->created_at?->timezone(config('app.timezone', 'UTC'))->format('M j, Y g:i A') }}</div>
                                    <div class="font-mono text-[11px] text-ink-subtle">{{ $export->uuid }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-ink-muted">
                                    @if (count($filterLabels) > 0)
                                        {{ implode(' | ', $filterLabels) }}
                                    @else
                                        Full Catalog
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs">
                                    <span
                                        data-export-status-badge
                                        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $statusClasses }}"
                                    >
                                        {{ $export->status->label() }}
                                    </span>
                                    <p
                                        data-export-error
                                        class="mt-1 text-xs text-danger {{ $export->isFailed() && $export->error_message ? '' : 'hidden' }}"
                                    >
                                        {{ $export->error_message }}
                                    </p>
                                </td>
                                <td data-export-action class="whitespace-nowrap px-5 py-3.5 text-right text-xs">
                                    @if ($export->isCompleted())
                                        <a
                                            href="{{ route('reports.valuation.exports.download', $export) }}"
                                            class="inline-flex items-center rounded-md border border-accent-border bg-accent-soft px-3 py-1.5 font-medium text-accent transition-colors duration-150 hover:bg-accent hover:text-white"
                                        >
                                            Download PDF
                                        </a>
                                    @elseif ($export->isFailed())
                                        <span class="text-ink-subtle">Unavailable</span>
                                    @else
                                        <span class="text-ink-subtle">Generating...</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
