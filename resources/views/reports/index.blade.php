@extends('layouts.app')

@section('title', 'Reports')
@section('breadcrumb', 'Administration / Reports')

@section('content')
    <x-page-header
        title="Reports"
        description="Operational inventory, stock movement, replenishment, and valuation reports generated from live database records."
    >
        <x-slot:actions>
            <a
                href="{{ route('dashboard') }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Overview
            </a>
        </x-slot:actions>
    </x-page-header>

    <section aria-label="Available inventory reports" class="overflow-hidden rounded-lg border border-line bg-surface">
        @include('reports._nav')

        <div class="grid grid-cols-1 gap-px bg-line sm:grid-cols-2 lg:grid-cols-3">
            <a href="{{ route('reports.inventory') }}" class="group block bg-surface p-6 transition-colors duration-150 hover:bg-surface-subtle">
                <p class="font-mono text-xs text-ink-subtle">01 / CATALOG BALANCES</p>
                <h2 class="mt-2 text-base font-semibold text-ink group-hover:text-accent">Inventory Report</h2>
                <p class="mt-1.5 text-xs leading-relaxed text-ink-muted">
                    Current product quantities, unit purchase and selling prices, and line-item inventory purchase value.
                </p>
                <p class="mt-4 font-mono text-xs font-medium text-ink">
                    {{ number_format($summary['total_products']) }} SKUs &middot; {{ number_format($summary['total_units']) }} units
                </p>
            </a>

            <a href="{{ route('reports.stock-in') }}" class="group block bg-surface p-6 transition-colors duration-150 hover:bg-surface-subtle">
                <p class="font-mono text-xs text-ink-subtle">02 / INBOUND RECEIPTS</p>
                <h2 class="mt-2 text-base font-semibold text-ink group-hover:text-accent">Stock In Report</h2>
                <p class="mt-1.5 text-xs leading-relaxed text-ink-muted">
                    Inbound stock receipts filtered by date range, product, category, and supplier.
                </p>
                <p class="mt-4 font-mono text-xs font-medium text-accent">
                    {{ number_format($summary['stock_in_count']) }} inbound {{ \Illuminate\Support\Str::plural('transaction', $summary['stock_in_count']) }}
                </p>
            </a>

            <a href="{{ route('reports.stock-out') }}" class="group block bg-surface p-6 transition-colors duration-150 hover:bg-surface-subtle">
                <p class="font-mono text-xs text-ink-subtle">03 / OUTBOUND DISPATCHES</p>
                <h2 class="mt-2 text-base font-semibold text-ink group-hover:text-accent">Stock Out Report</h2>
                <p class="mt-1.5 text-xs leading-relaxed text-ink-muted">
                    Outgoing stock dispatches across date ranges, products, categories, and suppliers.
                </p>
                <p class="mt-4 font-mono text-xs font-medium text-danger">
                    {{ number_format($summary['stock_out_count']) }} outbound {{ \Illuminate\Support\Str::plural('transaction', $summary['stock_out_count']) }}
                </p>
            </a>

            <a href="{{ route('reports.stock-movement') }}" class="group block bg-surface p-6 transition-colors duration-150 hover:bg-surface-subtle">
                <p class="font-mono text-xs text-ink-subtle">04 / COMBINED LEDGER</p>
                <h2 class="mt-2 text-base font-semibold text-ink group-hover:text-accent">Stock Movement Report</h2>
                <p class="mt-1.5 text-xs leading-relaxed text-ink-muted">
                    Combined inbound and outbound movement audit with date range, type, product, category, and supplier filters.
                </p>
                <p class="mt-4 font-mono text-xs font-medium text-ink">
                    {{ number_format($summary['stock_in_count'] + $summary['stock_out_count']) }} total movements
                </p>
            </a>

            <a href="{{ route('reports.low-stock') }}" class="group block bg-surface p-6 transition-colors duration-150 hover:bg-surface-subtle">
                <p class="font-mono text-xs text-ink-subtle">05 / REPLENISHMENT</p>
                <h2 class="mt-2 text-base font-semibold text-ink group-hover:text-accent">Low Stock Report</h2>
                <p class="mt-1.5 text-xs leading-relaxed text-ink-muted">
                    Products whose current stock is at or below their configured reorder threshold, separating zero-stock SKUs.
                </p>
                <p class="mt-4 font-mono text-xs font-medium {{ ($summary['low_stock_count'] + $summary['out_of_stock_count']) > 0 ? 'text-warning' : 'text-ink-muted' }}">
                    {{ number_format($summary['low_stock_count']) }} low stock &middot; {{ number_format($summary['out_of_stock_count']) }} out of stock
                </p>
            </a>

            <a href="{{ route('reports.valuation') }}" class="group block bg-surface p-6 transition-colors duration-150 hover:bg-surface-subtle">
                <p class="font-mono text-xs text-ink-subtle">06 / ESTIMATED VALUATION</p>
                <h2 class="mt-2 text-base font-semibold text-ink group-hover:text-accent">Inventory Valuation Report</h2>
                <p class="mt-1.5 text-xs leading-relaxed text-ink-muted">
                    Current inventory purchase value and potential selling value by category and SKU with methodology notes.
                </p>
                <p class="mt-4 font-mono text-xs font-medium text-ink">
                    Cost: {{ \App\Support\Currency::format($summary['total_purchase_value']) }} &middot; Selling: {{ \App\Support\Currency::format($summary['total_selling_value']) }}
                </p>
            </a>
        </div>
    </section>
@endsection
