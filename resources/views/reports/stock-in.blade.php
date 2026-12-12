@extends('layouts.app')

@section('title', 'Stock In Report')
@section('breadcrumb', 'Reports / Stock In')

@section('content')
    <x-page-header
        title="Stock In Report"
        description="Inbound stock receipt audit filtered by date range, product, category, and supplier."
    >
        <x-slot:actions>
            <a
                href="{{ route('reports.stock-in.export', array_merge(request()->query(), ['format' => 'csv'])) }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Export CSV
            </a>
            <a
                href="{{ route('reports.stock-in.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}"
                class="inline-flex items-center rounded-md border border-accent-border bg-accent-soft px-3.5 py-2 text-sm font-medium text-accent transition-colors duration-150 hover:bg-accent hover:text-white"
            >
                Export Excel
            </a>
            <a
                href="{{ route('stock-in.index') }}"
                class="inline-flex items-center rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover"
            >
                Record Stock In
            </a>
        </x-slot:actions>
    </x-page-header>

    <section aria-label="Stock In Report" class="overflow-hidden rounded-lg border border-line bg-surface">
        @include('reports._nav')

        <div class="grid grid-cols-1 gap-px border-b border-line bg-line sm:grid-cols-2">
            <div class="bg-surface-subtle px-5 py-3.5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Matching Inbound Transactions</p>
                <p class="mt-1 font-mono text-lg font-semibold text-ink">{{ number_format($summary['total_transactions']) }}</p>
            </div>
            <div class="bg-surface-subtle px-5 py-3.5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Total Quantity Received</p>
                <p class="mt-1 font-mono text-lg font-semibold text-accent">+{{ number_format($summary['total_quantity']) }}</p>
            </div>
        </div>

        @include('reports._filters', [
            'action' => route('reports.stock-in'),
            'filters' => $filters,
            'hasFilters' => $hasFilters,
            'productOptions' => $productOptions,
            'categories' => $categories,
            'suppliers' => $suppliers,
            'showDateRange' => true,
        ])

        @if ($transactions->isEmpty())
            <x-empty-state
                :heading="$hasFilters ? 'No matching Stock In records' : 'No Stock In transactions recorded'"
                :description="$hasFilters ? 'No inbound receipts matched your selected filters.' : 'Record inbound supplier deliveries to populate the Stock In report.'"
            >
                @if ($hasFilters)
                    <x-slot:actions>
                        <a
                            href="{{ route('reports.stock-in') }}"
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
                            <th scope="col" class="px-5 py-3">Transaction Date</th>
                            <th scope="col" class="px-5 py-3">Product</th>
                            <th scope="col" class="px-5 py-3">SKU</th>
                            <th scope="col" class="px-5 py-3">Supplier</th>
                            <th scope="col" class="px-5 py-3 text-right">Quantity Received</th>
                            <th scope="col" class="px-5 py-3">Reference Number</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($transactions as $transaction)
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
                                <td class="px-5 py-3.5 text-xs text-ink-muted">
                                    @if ($transaction->supplier)
                                        {{ $transaction->supplier->name }}@if ($transaction->supplier->trashed()) <span class="text-ink-subtle">(Archived)</span>@endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs font-semibold text-accent">
                                    +{{ number_format($transaction->quantity) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-ink-muted">
                                    <a href="{{ route('stock-transactions.show', $transaction) }}" class="hover:text-accent hover:underline">
                                        {{ $transaction->reference_number ?: '#' . $transaction->id }}
                                    </a>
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
