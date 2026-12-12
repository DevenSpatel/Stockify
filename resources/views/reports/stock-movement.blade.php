@extends('layouts.app')

@section('title', 'Stock Movement Report')
@section('breadcrumb', 'Reports / Stock Movement')

@section('content')
    <x-page-header
        title="Stock Movement Report"
        description="Combined incoming and outgoing stock transactions across date range, product, category, supplier, and movement type."
    >
        <x-slot:actions>
            <a
                href="{{ route('stock-transactions.index') }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Transaction History
            </a>
        </x-slot:actions>
    </x-page-header>

    <section aria-label="Stock Movement Report" class="overflow-hidden rounded-lg border border-line bg-surface">
        @include('reports._nav')

        <div class="grid grid-cols-1 gap-px border-b border-line bg-line sm:grid-cols-4">
            <div class="bg-surface-subtle px-5 py-3.5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Matching Transactions</p>
                <p class="mt-1 font-mono text-lg font-semibold text-ink">{{ number_format($summary['total_transactions']) }}</p>
            </div>
            <div class="bg-surface-subtle px-5 py-3.5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Total Stock In</p>
                <p class="mt-1 font-mono text-lg font-semibold text-accent">+{{ number_format($summary['total_stock_in']) }}</p>
            </div>
            <div class="bg-surface-subtle px-5 py-3.5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Total Stock Out</p>
                <p class="mt-1 font-mono text-lg font-semibold text-danger">
                    {{ $summary['total_stock_out'] > 0 ? '-' . number_format($summary['total_stock_out']) : '0' }}
                </p>
            </div>
            <div class="bg-surface-subtle px-5 py-3.5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Net Movement Delta</p>
                <p class="mt-1 font-mono text-lg font-semibold {{ $summary['net_change'] > 0 ? 'text-accent' : ($summary['net_change'] < 0 ? 'text-danger' : 'text-ink') }}">
                    {{ $summary['net_change'] > 0 ? '+' : '' }}{{ number_format($summary['net_change']) }}
                </p>
            </div>
        </div>

        @include('reports._filters', [
            'action' => route('reports.stock-movement'),
            'filters' => $filters,
            'hasFilters' => $hasFilters,
            'productOptions' => $productOptions,
            'categories' => $categories,
            'suppliers' => $suppliers,
            'types' => $types,
            'showDateRange' => true,
            'showType' => true,
        ])

        @if ($transactions->isEmpty())
            <x-empty-state
                :heading="$hasFilters ? 'No matching stock movements' : 'No stock movements recorded'"
                :description="$hasFilters ? 'No transactions matched your selected filter criteria.' : 'Record Stock In or Stock Out transactions to populate the Stock Movement report.'"
            >
                @if ($hasFilters)
                    <x-slot:actions>
                        <a
                            href="{{ route('reports.stock-movement') }}"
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
                            <th scope="col" class="px-5 py-3">Transaction ID</th>
                            <th scope="col" class="px-5 py-3">Date</th>
                            <th scope="col" class="px-5 py-3">Product</th>
                            <th scope="col" class="px-5 py-3">SKU</th>
                            <th scope="col" class="px-5 py-3">Type</th>
                            <th scope="col" class="px-5 py-3 text-right">Quantity</th>
                            <th scope="col" class="px-5 py-3">Reference Number</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($transactions as $transaction)
                            @php
                                $isStockIn = $transaction->type === \App\StockTransactionType::StockIn;
                            @endphp
                            <tr class="transition-colors duration-150 hover:bg-surface-subtle/70">
                                <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-ink-muted">
                                    <a href="{{ route('stock-transactions.show', $transaction) }}" class="hover:text-accent hover:underline">
                                        #{{ $transaction->id }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-xs text-ink-muted">
                                    {{ $transaction->transaction_date->format('M j, Y g:i A') }}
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

            @if ($transactions->hasPages())
                <div class="border-t border-line bg-surface px-5 py-3.5">
                    {{ $transactions->links() }}
                </div>
            @endif
        @endif
    </section>
@endsection
