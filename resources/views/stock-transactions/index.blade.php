@extends('layouts.app')

@section('title', 'Transaction History')
@section('breadcrumb', 'Movements / Transaction History')

@section('content')
    <x-page-header
        title="Transaction History"
        description="Complete audit ledger of inbound stock receipts and outbound dispatches."
    >
        <x-slot:actions>
            <a
                href="{{ route('stock-transactions.export', array_merge(request()->query(), ['format' => 'csv'])) }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Export CSV
            </a>
            <a
                href="{{ route('stock-transactions.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}"
                class="inline-flex items-center rounded-md border border-accent-border bg-accent-soft px-3.5 py-2 text-sm font-medium text-accent transition-colors duration-150 hover:bg-accent hover:text-white"
            >
                Export Excel
            </a>
            <a
                href="{{ route('stock-out.index') }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Stock Out
            </a>
            <a
                href="{{ route('stock-in.index') }}"
                class="inline-flex items-center gap-1.5 rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-1"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14" />
                    <path d="M12 5v14" />
                </svg>
                <span>Stock In</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <section aria-labelledby="transaction-ledger-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        <div class="space-y-4 border-b border-line px-5 py-4">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 id="transaction-ledger-heading" class="text-sm font-semibold text-ink">Inventory Movement Ledger</h2>
                    <p class="text-xs text-ink-muted">
                        {{ $transactions->total() }} {{ \Illuminate\Support\Str::plural('transaction', $transactions->total()) }}
                        @if ($search !== '')
                            matching &ldquo;{{ $search }}&rdquo;
                        @endif
                    </p>
                </div>
            </div>

            <x-form-errors />

            <form method="GET" action="{{ route('stock-transactions.index') }}" class="grid grid-cols-1 gap-2.5 sm:grid-cols-12 sm:items-end">
                <div class="sm:col-span-4">
                    <label for="transaction-search" class="mb-1 block text-xs font-medium text-ink-muted">Product Name or SKU</label>
                    <div class="relative">
                        <input
                            id="transaction-search"
                            name="search"
                            type="search"
                            value="{{ $search }}"
                            placeholder="Search by product name or SKU..."
                            class="block w-full rounded-md border border-line-strong bg-surface py-1.5 pr-3 pl-8 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                        >
                        <svg class="pointer-events-none absolute top-1/2 left-2.5 h-4 w-4 -translate-y-1/2 text-ink-subtle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label for="type-filter" class="mb-1 block text-xs font-medium text-ink-muted">Movement Type</label>
                    <select
                        id="type-filter"
                        name="type"
                        class="block w-full rounded-md border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                    >
                        <option value="">All Types</option>
                        @foreach ($types as $typeOption)
                            <option value="{{ $typeOption->value }}" @selected($selectedType === $typeOption->value)>
                                {{ $typeOption->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="date-from-filter" class="mb-1 block text-xs font-medium text-ink-muted">From Date</label>
                    <input
                        id="date-from-filter"
                        name="date_from"
                        type="date"
                        value="{{ $dateFrom }}"
                        class="block w-full rounded-md border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                    >
                </div>

                <div class="sm:col-span-2">
                    <label for="date-to-filter" class="mb-1 block text-xs font-medium text-ink-muted">To Date</label>
                    <input
                        id="date-to-filter"
                        name="date_to"
                        type="date"
                        value="{{ $dateTo }}"
                        class="block w-full rounded-md border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                    >
                </div>

                <div class="flex items-center gap-2 sm:col-span-2 sm:justify-end">
                    <button
                        type="submit"
                        class="w-full rounded-md border border-line bg-surface px-3 py-1.5 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle sm:w-auto"
                    >
                        Filter
                    </button>

                    @if ($hasFilters)
                        <a
                            href="{{ route('stock-transactions.index') }}"
                            class="rounded-md border border-line bg-surface-subtle px-3 py-1.5 text-sm font-medium text-ink-muted transition-colors duration-150 hover:text-ink"
                        >
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        @if ($transactions->isEmpty())
            @if ($hasFilters)
                <x-empty-state
                    heading="No matching stock transactions"
                    description="No inventory movements matched your search, type, or date range criteria."
                >
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                    </x-slot:icon>
                    <x-slot:actions>
                        <a
                            href="{{ route('stock-transactions.index') }}"
                            class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                        >
                            Clear Filters
                        </a>
                    </x-slot:actions>
                </x-empty-state>
            @else
                <x-empty-state
                    heading="No stock movements recorded yet"
                    description="Record inbound supplier deliveries or outbound stock dispatches to populate the movement ledger."
                >
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3v12" />
                            <path d="m8 11 4 4 4-4" />
                            <path d="M8 5H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-4" />
                        </svg>
                    </x-slot:icon>
                    <x-slot:actions>
                        <a
                            href="{{ route('stock-in.index') }}"
                            class="inline-flex items-center rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover"
                        >
                            Record Stock In
                        </a>
                        <a
                            href="{{ route('stock-out.index') }}"
                            class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                        >
                            Record Stock Out
                        </a>
                    </x-slot:actions>
                </x-empty-state>
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-surface-subtle text-xs font-medium uppercase tracking-wider text-ink-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3">ID</th>
                            <th scope="col" class="px-5 py-3">Transaction Date</th>
                            <th scope="col" class="px-5 py-3">Product</th>
                            <th scope="col" class="px-5 py-3">SKU</th>
                            <th scope="col" class="px-5 py-3">Type</th>
                            <th scope="col" class="px-5 py-3 text-right">Quantity</th>
                            <th scope="col" class="px-5 py-3">Reference</th>
                            <th scope="col" class="px-5 py-3">Notes</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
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
                                    {{ $isStockIn ? '+' : '-' }}{{ $transaction->quantity }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-ink-muted">
                                    {{ $transaction->reference_number ?: '—' }}
                                </td>
                                <td class="max-w-xs truncate px-5 py-3.5 text-xs text-ink-muted" title="{{ $transaction->notes }}">
                                    {{ $transaction->notes ? \Illuminate\Support\Str::limit($transaction->notes, 45) : '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <a
                                        href="{{ route('stock-transactions.show', $transaction) }}"
                                        class="rounded-md border border-line bg-surface px-2.5 py-1 text-xs font-medium text-ink-muted transition-colors duration-150 hover:bg-surface-subtle hover:text-ink"
                                    >
                                        View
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
