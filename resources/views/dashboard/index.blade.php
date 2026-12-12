@extends('layouts.app')

@section('title', 'Inventory Overview')
@section('breadcrumb', 'Overview')

@section('content')
    @php
        $timezone = (string) config('app.timezone', 'UTC');
        $today = \Carbon\CarbonImmutable::now($timezone);
        $preset7From = $today->subDays(6)->format('Y-m-d');
        $preset14From = $today->subDays(13)->format('Y-m-d');
        $preset30From = $today->subDays(29)->format('Y-m-d');
        $todayStr = $today->format('Y-m-d');
        $comparison = $movementAnalytics['comparison'];
    @endphp

    <x-page-header
        title="Inventory Overview"
        description="Real-time catalog metrics, estimated inventory valuation, replenishment alerts, and stock movement trends."
    >
        <x-slot:actions>
            <a
                href="{{ route('reports.index') }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Reports
            </a>
            <a
                href="{{ route('stock-out.index') }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Stock Out
            </a>
            <a
                href="{{ route('stock-in.index') }}"
                class="inline-flex items-center rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover"
            >
                Stock In
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- Key Inventory Metrics --}}
    <section aria-labelledby="key-metrics-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        <div class="flex flex-col gap-1 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 id="key-metrics-heading" class="text-sm font-semibold text-ink">Key Inventory Metrics</h2>
                <p class="text-xs text-ink-muted">Live totals computed directly from current catalog and ledger records ({{ $timezone }}).</p>
            </div>
            <a href="{{ route('products.index') }}" class="text-xs font-medium text-accent hover:text-accent-hover">
                Manage Products &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 gap-px bg-line sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ route('products.index') }}" class="group block bg-surface p-5 transition-colors duration-150 hover:bg-surface-subtle">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Total Products</p>
                <p class="mt-2 font-mono text-2xl font-semibold tracking-tight text-ink group-hover:text-accent">
                    {{ number_format($metrics['total_products']) }}
                </p>
                <p class="mt-1 text-xs text-ink-subtle">Active catalog SKUs</p>
            </a>

            <a href="{{ route('categories.index') }}" class="group block bg-surface p-5 transition-colors duration-150 hover:bg-surface-subtle">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Total Categories</p>
                <p class="mt-2 font-mono text-2xl font-semibold tracking-tight text-ink group-hover:text-accent">
                    {{ number_format($metrics['total_categories']) }}
                </p>
                <p class="mt-1 text-xs text-ink-subtle">Catalog classifications</p>
            </a>

            <a href="{{ route('suppliers.index') }}" class="group block bg-surface p-5 transition-colors duration-150 hover:bg-surface-subtle">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Total Suppliers</p>
                <p class="mt-2 font-mono text-2xl font-semibold tracking-tight text-ink group-hover:text-accent">
                    {{ number_format($metrics['total_suppliers']) }}
                </p>
                <p class="mt-1 text-xs text-ink-subtle">Registered vendors</p>
            </a>

            <div class="bg-surface p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Total Units in Stock</p>
                <p class="mt-2 font-mono text-2xl font-semibold tracking-tight text-ink">
                    {{ number_format($metrics['total_units_in_stock']) }}
                </p>
                <p class="mt-1 text-xs text-ink-subtle">On-hand quantity across all SKUs</p>
            </div>

            <a href="{{ route('reports.stock-in', ['date_from' => $todayStr, 'date_to' => $todayStr]) }}" class="group block bg-surface p-5 transition-colors duration-150 hover:bg-surface-subtle">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Stock In Today</p>
                <p class="mt-2 font-mono text-2xl font-semibold tracking-tight text-accent">
                    +{{ number_format($metrics['stock_in_today']) }}
                </p>
                <p class="mt-1 text-xs text-ink-subtle">Units received on {{ $today->format('M j, Y') }}</p>
            </a>

            <a href="{{ route('reports.stock-out', ['date_from' => $todayStr, 'date_to' => $todayStr]) }}" class="group block bg-surface p-5 transition-colors duration-150 hover:bg-surface-subtle">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Stock Out Today</p>
                <p class="mt-2 font-mono text-2xl font-semibold tracking-tight {{ $metrics['stock_out_today'] > 0 ? 'text-danger' : 'text-ink' }}">
                    {{ $metrics['stock_out_today'] > 0 ? '-' . number_format($metrics['stock_out_today']) : '0' }}
                </p>
                <p class="mt-1 text-xs text-ink-subtle">Units dispatched on {{ $today->format('M j, Y') }}</p>
            </a>

            <a href="{{ route('reports.low-stock', ['stock_status' => 'low_stock']) }}" class="group block bg-surface p-5 transition-colors duration-150 hover:bg-surface-subtle">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Low Stock Products</p>
                <p class="mt-2 font-mono text-2xl font-semibold tracking-tight {{ $metrics['low_stock_products'] > 0 ? 'text-warning' : 'text-ink' }}">
                    {{ number_format($metrics['low_stock_products']) }}
                </p>
                <p class="mt-1 text-xs text-ink-subtle">Non-zero SKUs at or below threshold</p>
            </a>

            <a href="{{ route('reports.low-stock', ['stock_status' => 'out_of_stock']) }}" class="group block bg-surface p-5 transition-colors duration-150 hover:bg-surface-subtle">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Out of Stock Products</p>
                <p class="mt-2 font-mono text-2xl font-semibold tracking-tight {{ $metrics['out_of_stock_products'] > 0 ? 'text-danger' : 'text-ink' }}">
                    {{ number_format($metrics['out_of_stock_products']) }}
                </p>
                <p class="mt-1 text-xs text-ink-subtle">SKUs with zero units on hand</p>
            </a>
        </div>

        {{-- Estimated Inventory Valuation Strip --}}
        <div class="grid grid-cols-1 gap-px border-t border-line bg-line sm:grid-cols-2">
            <div class="bg-surface-subtle px-5 py-4">
                <div class="flex items-baseline justify-between gap-4">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Total Inventory Purchase Value</p>
                        <p class="mt-0.5 text-xs text-ink-subtle">Sum of (Current Quantity &times; Purchase Price)</p>
                    </div>
                    <p class="font-mono text-xl font-semibold tracking-tight text-ink">
                        {{ \App\Support\Currency::format($metrics['total_purchase_value']) }}
                    </p>
                </div>
            </div>

            <div class="bg-surface-subtle px-5 py-4">
                <div class="flex items-baseline justify-between gap-4">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Total Potential Selling Value</p>
                        <p class="mt-0.5 text-xs text-ink-subtle">Sum of (Current Quantity &times; Selling Price)</p>
                    </div>
                    <p class="font-mono text-xl font-semibold tracking-tight text-ink">
                        {{ \App\Support\Currency::format($metrics['total_selling_value']) }}
                    </p>
                </div>
            </div>
        </div>

        <div class="flex flex-col gap-2 border-t border-line bg-surface px-5 py-3 text-xs text-ink-muted sm:flex-row sm:items-center sm:justify-between">
            <p>
                Valuation figures represent current estimated inventory value based on on-hand stock and catalog pricing, not actual sales revenue or realized profit.
            </p>
            <a href="{{ route('reports.valuation') }}" class="shrink-0 font-medium text-accent hover:text-accent-hover">
                Valuation Report &rarr;
            </a>
        </div>
    </section>

    {{-- Stock Movement Trends --}}
    <section aria-labelledby="movement-trends-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        <div class="space-y-4 border-b border-line px-5 py-4">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 id="movement-trends-heading" class="text-sm font-semibold text-ink">Stock Movement Trends</h2>
                    <p class="text-xs text-ink-muted">
                        Inbound vs. outbound unit activity from <span class="font-mono text-ink">{{ $dateFrom }}</span> through <span class="font-mono text-ink">{{ $dateTo }}</span>.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('dashboard', ['date_from' => $preset7From, 'date_to' => $todayStr]) }}"
                        class="rounded-md border border-line px-2.5 py-1 text-xs font-medium transition-colors duration-150 {{ $dateFrom === $preset7From && $dateTo === $todayStr ? 'border-accent-border bg-accent-soft text-accent' : 'bg-surface text-ink-muted hover:bg-surface-subtle hover:text-ink' }}"
                    >
                        7D
                    </a>
                    <a
                        href="{{ route('dashboard', ['date_from' => $preset14From, 'date_to' => $todayStr]) }}"
                        class="rounded-md border border-line px-2.5 py-1 text-xs font-medium transition-colors duration-150 {{ ! $isCustomRange || ($dateFrom === $preset14From && $dateTo === $todayStr) ? 'border-accent-border bg-accent-soft text-accent' : 'bg-surface text-ink-muted hover:bg-surface-subtle hover:text-ink' }}"
                    >
                        14D
                    </a>
                    <a
                        href="{{ route('dashboard', ['date_from' => $preset30From, 'date_to' => $todayStr]) }}"
                        class="rounded-md border border-line px-2.5 py-1 text-xs font-medium transition-colors duration-150 {{ $dateFrom === $preset30From && $dateTo === $todayStr ? 'border-accent-border bg-accent-soft text-accent' : 'bg-surface text-ink-muted hover:bg-surface-subtle hover:text-ink' }}"
                    >
                        30D
                    </a>

                    <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
                        <label for="dashboard-date-from" class="sr-only">From date</label>
                        <input
                            id="dashboard-date-from"
                            name="date_from"
                            type="date"
                            value="{{ old('date_from', $dateFrom) }}"
                            class="rounded-md border border-line-strong bg-surface px-2.5 py-1 text-xs text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                        >
                        <span class="text-xs text-ink-subtle">to</span>
                        <label for="dashboard-date-to" class="sr-only">To date</label>
                        <input
                            id="dashboard-date-to"
                            name="date_to"
                            type="date"
                            value="{{ old('date_to', $dateTo) }}"
                            class="rounded-md border border-line-strong bg-surface px-2.5 py-1 text-xs text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                        >
                        <button
                            type="submit"
                            class="rounded-md border border-line bg-surface px-3 py-1 text-xs font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                        >
                            Apply
                        </button>
                        @if ($isCustomRange)
                            <a
                                href="{{ route('dashboard') }}"
                                class="rounded-md border border-line bg-surface-subtle px-2.5 py-1 text-xs font-medium text-ink-muted hover:text-ink"
                            >
                                Reset
                            </a>
                        @endif
                    </form>
                </div>
            </div>

            @if ($errors->has('date_from') || $errors->has('date_to'))
                <div role="alert" class="rounded-md border border-danger-border bg-danger-soft px-3.5 py-2 text-xs text-danger">
                    {{ $errors->first('date_from') ?: $errors->first('date_to') }}
                </div>
            @endif
        </div>

        {{-- Stock In vs Stock Out Comparison Summary --}}
        <div class="grid grid-cols-1 gap-px border-b border-line bg-line sm:grid-cols-3">
            <div class="bg-surface px-5 py-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium uppercase tracking-wider text-ink-muted">Period Stock In</span>
                    <span class="inline-block h-2 w-2 rounded-xs bg-accent" aria-hidden="true"></span>
                </div>
                <p class="mt-1.5 font-mono text-lg font-semibold text-accent">+{{ number_format($comparison['total_in']) }}</p>
                <p class="text-xs text-ink-subtle">{{ number_format($comparison['count_in']) }} {{ \Illuminate\Support\Str::plural('receipt', $comparison['count_in']) }} ({{ $comparison['in_share_percent'] }}% of volume)</p>
            </div>

            <div class="bg-surface px-5 py-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium uppercase tracking-wider text-ink-muted">Period Stock Out</span>
                    <span class="inline-block h-2 w-2 rounded-xs bg-danger" aria-hidden="true"></span>
                </div>
                <p class="mt-1.5 font-mono text-lg font-semibold text-danger">{{ $comparison['total_out'] > 0 ? '-' . number_format($comparison['total_out']) : '0' }}</p>
                <p class="text-xs text-ink-subtle">{{ number_format($comparison['count_out']) }} {{ \Illuminate\Support\Str::plural('dispatch', $comparison['count_out']) }} ({{ $comparison['out_share_percent'] }}% of volume)</p>
            </div>

            <div class="bg-surface px-5 py-4">
                <span class="text-xs font-medium uppercase tracking-wider text-ink-muted">Net Period Movement</span>
                <p class="mt-1.5 font-mono text-lg font-semibold {{ $comparison['net_change'] > 0 ? 'text-accent' : ($comparison['net_change'] < 0 ? 'text-danger' : 'text-ink') }}">
                    {{ $comparison['net_change'] > 0 ? '+' : '' }}{{ number_format($comparison['net_change']) }}
                </p>
                <p class="text-xs text-ink-subtle">{{ number_format($comparison['total_transactions']) }} total {{ \Illuminate\Support\Str::plural('transaction', $comparison['total_transactions']) }}</p>
            </div>
        </div>

        @if ($movementAnalytics['has_transactions'])
            {{-- Proportional Stock In vs Stock Out Bar --}}
            <div class="border-b border-line bg-surface-subtle px-5 py-3">
                <div class="flex items-center justify-between text-xs text-ink-muted">
                    <span>Stock In vs. Stock Out Share</span>
                    <span class="font-mono text-[11px]">
                        In {{ $comparison['in_share_percent'] }}% / Out {{ $comparison['out_share_percent'] }}%
                    </span>
                </div>
                <div class="mt-1.5 flex h-2 w-full overflow-hidden rounded-sm bg-line">
                    @if ($comparison['in_share_percent'] > 0)
                        <div class="bg-accent" style="width: {{ $comparison['in_share_percent'] }}%"></div>
                    @endif
                    @if ($comparison['out_share_percent'] > 0)
                        <div class="bg-danger" style="width: {{ $comparison['out_share_percent'] }}%"></div>
                    @endif
                </div>
            </div>
        @endif

        {{-- Daily Trends SVG Chart --}}
        <div class="border-b border-line p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Daily Stock Movement Trends</h3>
                    <p class="text-xs text-ink-subtle">Daily inbound and outbound quantities across the selected range.</p>
                </div>
                <div class="flex items-center gap-4 text-xs text-ink-muted">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="inline-block h-2.5 w-2.5 rounded-xs bg-accent" aria-hidden="true"></span>
                        Stock In
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="inline-block h-2.5 w-2.5 rounded-xs bg-danger" aria-hidden="true"></span>
                        Stock Out
                    </span>
                </div>
            </div>

            <x-movement-bar-chart
                :series="$movementAnalytics['daily_series']"
                title="Daily Stock In and Stock Out chart"
                empty-heading="No stock movements in this date range"
                empty-description="Adjust the date range above or record Stock In and Stock Out transactions to view daily trends."
            />
        </div>

        {{-- Monthly Summary & Top Product Movements --}}
        <div class="grid grid-cols-1 divide-y divide-line lg:grid-cols-2 lg:divide-x lg:divide-y-0">
            <div class="p-5">
                <div class="mb-3 flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Monthly Movement Summary</h3>
                        <p class="text-xs text-ink-subtle">Monthly totals within the selected date range.</p>
                    </div>
                    <a href="{{ route('reports.stock-movement', ['date_from' => $dateFrom, 'date_to' => $dateTo]) }}" class="text-xs font-medium text-accent hover:text-accent-hover">
                        Full Report &rarr;
                    </a>
                </div>

                @if (! $movementAnalytics['has_transactions'])
                    <x-empty-state
                        heading="No monthly data"
                        description="No transactions were recorded during the selected months."
                    />
                @else
                    <x-movement-bar-chart
                        :series="$movementAnalytics['monthly_series']"
                        title="Monthly Stock Movement summary chart"
                        :height="170"
                    />

                    <div class="mt-4 overflow-x-auto rounded-md border border-line">
                        <table class="min-w-full divide-y divide-line text-left text-xs">
                            <thead class="bg-surface-subtle font-medium uppercase tracking-wider text-ink-muted">
                                <tr>
                                    <th scope="col" class="px-3.5 py-2">Month</th>
                                    <th scope="col" class="px-3.5 py-2 text-right">Stock In</th>
                                    <th scope="col" class="px-3.5 py-2 text-right">Stock Out</th>
                                    <th scope="col" class="px-3.5 py-2 text-right">Net</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-surface">
                                @foreach ($movementAnalytics['monthly_series'] as $monthRow)
                                    <tr>
                                        <td class="px-3.5 py-2 font-medium text-ink">{{ $monthRow['label'] }}</td>
                                        <td class="px-3.5 py-2 text-right font-mono text-accent">+{{ number_format($monthRow['stock_in']) }}</td>
                                        <td class="px-3.5 py-2 text-right font-mono text-danger">{{ $monthRow['stock_out'] > 0 ? '-' . number_format($monthRow['stock_out']) : '0' }}</td>
                                        <td class="px-3.5 py-2 text-right font-mono font-medium {{ $monthRow['net'] > 0 ? 'text-accent' : ($monthRow['net'] < 0 ? 'text-danger' : 'text-ink-muted') }}">
                                            {{ $monthRow['net'] > 0 ? '+' : '' }}{{ number_format($monthRow['net']) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="p-5">
                <div class="mb-3 flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Product Movement Summary</h3>
                        <p class="text-xs text-ink-subtle">Most active products by unit volume in the selected period.</p>
                    </div>
                </div>

                @if ($movementAnalytics['product_summaries']->isEmpty())
                    <x-empty-state
                        heading="No product movements"
                        description="Record Stock In or Stock Out transactions to compare product activity."
                    />
                @else
                    <div class="overflow-x-auto rounded-md border border-line">
                        <table class="min-w-full divide-y divide-line text-left text-xs">
                            <thead class="bg-surface-subtle font-medium uppercase tracking-wider text-ink-muted">
                                <tr>
                                    <th scope="col" class="px-3.5 py-2">Product</th>
                                    <th scope="col" class="px-3.5 py-2 text-right">In</th>
                                    <th scope="col" class="px-3.5 py-2 text-right">Out</th>
                                    <th scope="col" class="px-3.5 py-2 text-right">Net</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-surface">
                                @foreach ($movementAnalytics['product_summaries'] as $item)
                                    <tr class="hover:bg-surface-subtle/70">
                                        <td class="px-3.5 py-2.5">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <a href="{{ route('products.show', $item->id) }}" class="font-medium text-ink hover:text-accent hover:underline">
                                                    {{ $item->name }}
                                                </a>
                                                @if ($item->deleted_at !== null)
                                                    <x-archived-badge />
                                                @endif
                                            </div>
                                            <p class="font-mono text-[11px] text-ink-subtle">{{ $item->sku }}</p>
                                        </td>
                                        <td class="whitespace-nowrap px-3.5 py-2.5 text-right font-mono text-accent">
                                            +{{ number_format($item->stock_in_total) }}
                                        </td>
                                        <td class="whitespace-nowrap px-3.5 py-2.5 text-right font-mono text-danger">
                                            {{ $item->stock_out_total > 0 ? '-' . number_format($item->stock_out_total) : '0' }}
                                        </td>
                                        <td class="whitespace-nowrap px-3.5 py-2.5 text-right font-mono font-semibold {{ $item->net_change > 0 ? 'text-accent' : ($item->net_change < 0 ? 'text-danger' : 'text-ink-muted') }}">
                                            {{ $item->net_change > 0 ? '+' : '' }}{{ number_format($item->net_change) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Low-Stock & Out-of-Stock Monitoring --}}
    <section aria-labelledby="low-stock-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        <div class="flex flex-col gap-1 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 id="low-stock-heading" class="text-sm font-semibold text-ink">Low-Stock Products</h2>
                <p class="text-xs text-ink-muted">
                    Products with non-zero stock at or below their configured reorder threshold ({{ number_format($metrics['low_stock_products']) }} {{ \Illuminate\Support\Str::plural('item', $metrics['low_stock_products']) }}). Out-of-stock items are tracked separately.
                </p>
            </div>
            <a href="{{ route('reports.low-stock') }}" class="text-xs font-medium text-accent hover:text-accent-hover">
                Low Stock Report &rarr;
            </a>
        </div>

        @if ($lowStockProducts->isEmpty())
            <x-empty-state
                heading="No low-stock products"
                description="All stocked products are currently above their configured reorder thresholds."
            />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-surface-subtle text-xs font-medium uppercase tracking-wider text-ink-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3">Product</th>
                            <th scope="col" class="px-5 py-3">SKU</th>
                            <th scope="col" class="px-5 py-3">Category</th>
                            <th scope="col" class="px-5 py-3 text-right">On Hand</th>
                            <th scope="col" class="px-5 py-3 text-right">Threshold</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($lowStockProducts as $product)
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
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs font-semibold text-warning">
                                    {{ number_format($product->quantity) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs text-ink-muted">
                                    {{ number_format($product->low_stock_threshold) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <x-stock-status-label :product="$product" />
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a
                                            href="{{ route('products.show', $product) }}"
                                            class="rounded-md border border-line bg-surface px-2.5 py-1 text-xs font-medium text-ink-muted transition-colors duration-150 hover:bg-surface-subtle hover:text-ink"
                                        >
                                            Details
                                        </a>
                                        <a
                                            href="{{ route('stock-in.index', ['product_id' => $product->id]) }}"
                                            class="rounded-md border border-accent-border bg-accent-soft px-2.5 py-1 text-xs font-medium text-accent transition-colors duration-150 hover:bg-accent hover:text-white"
                                        >
                                            Restock
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($outOfStockProducts->isNotEmpty())
            <div class="border-t border-line bg-danger-soft/40 px-5 py-4">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-danger">
                            Out of Stock ({{ number_format($metrics['out_of_stock_products']) }})
                        </h3>
                        <p class="text-xs text-ink-muted">Products with zero units remaining require immediate replenishment.</p>
                    </div>
                    <a href="{{ route('reports.low-stock', ['stock_status' => 'out_of_stock']) }}" class="text-xs font-medium text-danger hover:underline">
                        View All Out of Stock &rarr;
                    </a>
                </div>

                <div class="mt-3 divide-y divide-line rounded-md border border-danger-border bg-surface">
                    @foreach ($outOfStockProducts as $zeroProduct)
                        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5 text-xs">
                            <div class="flex items-center gap-3">
                                <x-stock-status-label :product="$zeroProduct" />
                                <a href="{{ route('products.show', $zeroProduct) }}" class="font-medium text-ink hover:text-accent hover:underline">
                                    {{ $zeroProduct->name }}
                                </a>
                                <span class="font-mono text-ink-subtle">{{ $zeroProduct->sku }}</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-mono text-ink-muted">Threshold: {{ $zeroProduct->low_stock_threshold }}</span>
                                <a
                                    href="{{ route('stock-in.index', ['product_id' => $zeroProduct->id]) }}"
                                    class="font-medium text-accent hover:text-accent-hover"
                                >
                                    Stock In &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    {{-- Recent Inventory Activity --}}
    <section aria-labelledby="movements-ledger-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        <div class="flex flex-col gap-1 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 id="movements-ledger-heading" class="text-sm font-semibold text-ink">Recent Inventory Activity</h2>
                <p class="text-xs text-ink-muted">Latest inbound receipts and outbound dispatches recorded in the stock ledger.</p>
            </div>
            <a href="{{ route('stock-transactions.index') }}" class="text-xs font-medium text-accent hover:text-accent-hover">
                View Full Transaction History &rarr;
            </a>
        </div>

        @if ($recentTransactions->isEmpty())
            <x-empty-state
                heading="No stock movements logged"
                description="Stock In and Stock Out transactions will appear here once stock operations are recorded."
            >
                <x-slot:icon>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3v12" />
                        <path d="m8 11 4 4 4-4" />
                        <path d="M8 5H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-4" />
                    </svg>
                </x-slot:icon>
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-surface-subtle text-xs font-medium uppercase tracking-wider text-ink-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3">Date</th>
                            <th scope="col" class="px-5 py-3">Product</th>
                            <th scope="col" class="px-5 py-3">SKU</th>
                            <th scope="col" class="px-5 py-3">Type</th>
                            <th scope="col" class="px-5 py-3 text-right">Quantity</th>
                            <th scope="col" class="px-5 py-3">Reference Number</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($recentTransactions as $transaction)
                            @php
                                $isStockIn = $transaction->type === \App\StockTransactionType::StockIn;
                            @endphp
                            <tr class="transition-colors duration-150 hover:bg-surface-subtle/70">
                                <td class="whitespace-nowrap px-5 py-3.5 text-xs text-ink-muted">
                                    <a href="{{ route('stock-transactions.show', $transaction) }}" class="hover:text-accent hover:underline">
                                        {{ $transaction->transaction_date->format('M j, Y g:i A') }}
                                    </a>
                                </td>
                                <td class="px-5 py-3.5 font-medium text-ink">
                                    @if ($transaction->product)
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <a href="{{ route('products.show', $transaction->product) }}" class="hover:text-accent hover:underline">
                                                {{ $transaction->product->name }}
                                            </a>
                                            @if ($transaction->product->trashed())
                                                <x-archived-badge />
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-ink-subtle">&mdash;</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-ink-muted">
                                    {{ $transaction->product?->sku ?? '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <x-stock-type-label :type="$transaction->type" />
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs font-semibold {{ $isStockIn ? 'text-accent' : 'text-danger' }}">
                                    {{ $isStockIn ? '+' : '-' }}{{ number_format($transaction->quantity) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-ink-muted">
                                    {{ $transaction->reference_number ?: '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
