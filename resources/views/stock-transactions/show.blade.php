@extends('layouts.app')

@section('title', 'Transaction #' . $transaction->id)
@section('breadcrumb', 'Movements / Transaction #' . $transaction->id)

@php
    $isStockIn = $transaction->type === \App\StockTransactionType::StockIn;
    $compensatingRoute = $isStockIn
        ? route('stock-out.index', ['product_id' => $transaction->product_id, 'correcting' => $transaction->id])
        : route('stock-in.index', ['product_id' => $transaction->product_id, 'correcting' => $transaction->id]);
    $compensatingLabel = $isStockIn
        ? 'Record Compensating Stock Out'
        : 'Record Compensating Stock In';
@endphp

@section('content')
    <x-page-header
        :title="'Transaction #' . $transaction->id"
        :description="$transaction->type->label() . ' recorded on ' . $transaction->transaction_date->format('M j, Y \a\t g:i A')"
    >
        <x-slot:actions>
            <a
                href="{{ route('stock-transactions.index') }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Back to History
            </a>
            @if ($transaction->product && ! $transaction->product->trashed())
                <a
                    href="{{ $compensatingRoute }}"
                    class="inline-flex items-center rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover"
                >
                    {{ $compensatingLabel }}
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <section aria-labelledby="transaction-details-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        <div class="flex items-center justify-between border-b border-line px-5 py-4">
            <h2 id="transaction-details-heading" class="text-sm font-semibold text-ink">Transaction Record Details</h2>
            <x-stock-type-label :type="$transaction->type" />
        </div>

        <dl class="grid grid-cols-1 divide-y divide-line sm:grid-cols-2 sm:divide-y-0">
            <div class="border-line px-5 py-4 sm:border-r sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Transaction ID</dt>
                <dd class="mt-1 font-mono text-sm font-medium text-ink">#{{ $transaction->id }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Transaction Date</dt>
                <dd class="mt-1 text-sm text-ink">{{ $transaction->transaction_date->format('M j, Y \a\t g:i A') }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-r sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Product</dt>
                <dd class="mt-1 text-sm font-medium text-ink">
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
                </dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Product SKU</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ $transaction->product?->sku ?? '—' }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-r sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Movement Quantity</dt>
                <dd class="mt-1 font-mono text-sm font-semibold {{ $isStockIn ? 'text-accent' : 'text-danger' }}">
                    {{ $isStockIn ? '+' : '-' }}{{ $transaction->quantity }}
                </dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Current Product Stock</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ $transaction->product?->quantity ?? '—' }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-r sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Supplier</dt>
                <dd class="mt-1 text-sm text-ink">
                    @if ($transaction->supplier)
                        <div class="flex flex-wrap items-center gap-1.5">
                            <a href="{{ route('suppliers.show', $transaction->supplier) }}" class="hover:text-accent hover:underline">
                                {{ $transaction->supplier->name }}
                            </a>
                            @if ($transaction->supplier->trashed())
                                <x-archived-badge />
                            @endif
                        </div>
                    @elseif ($transaction->product?->supplier && $isStockIn)
                        <span class="text-ink-muted">{{ $transaction->product->supplier->name }} (Catalog default)</span>
                    @else
                        <span class="text-ink-subtle">&mdash;</span>
                    @endif
                </dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Reference Number</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ $transaction->reference_number ?: '—' }}</dd>
            </div>
            @if ($transaction->correctedTransaction)
                <div class="border-line px-5 py-4 sm:col-span-2 sm:border-b">
                    <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Compensates Transaction</dt>
                    <dd class="mt-1 text-sm text-ink">
                        <a href="{{ route('stock-transactions.show', $transaction->correctedTransaction) }}" class="font-mono font-medium text-accent hover:underline">
                            #{{ $transaction->correctedTransaction->id }}
                        </a>
                        ({{ $transaction->correctedTransaction->type->label() }} of {{ $transaction->correctedTransaction->quantity }} units)
                    </dd>
                </div>
            @endif
            <div class="border-line px-5 py-4 sm:col-span-2 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Notes</dt>
                <dd class="mt-1 whitespace-pre-line text-sm leading-relaxed text-ink">
                    {{ $transaction->notes ?: 'No notes recorded.' }}
                </dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-r">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Logged At</dt>
                <dd class="mt-1 text-sm text-ink">{{ $transaction->created_at->format('M j, Y \a\t g:i A') }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Audit Status</dt>
                <dd class="mt-1 text-sm text-ink-muted">Immutable ledger entry</dd>
            </div>
        </dl>
    </section>

    @if ($transaction->compensatingTransactions->isNotEmpty())
        <section aria-labelledby="compensating-movements-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
            <div class="border-b border-line px-5 py-4">
                <h2 id="compensating-movements-heading" class="text-sm font-semibold text-ink">Recorded Compensating Movements</h2>
                <p class="text-xs text-ink-muted">Subsequent adjustments linked to this transaction.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-surface-subtle text-xs font-medium uppercase tracking-wider text-ink-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3">ID</th>
                            <th scope="col" class="px-5 py-3">Date</th>
                            <th scope="col" class="px-5 py-3">Type</th>
                            <th scope="col" class="px-5 py-3 text-right">Quantity</th>
                            <th scope="col" class="px-5 py-3">Reference</th>
                            <th scope="col" class="px-5 py-3">Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($transaction->compensatingTransactions as $compensation)
                            @php
                                $compIsIn = $compensation->type === \App\StockTransactionType::StockIn;
                            @endphp
                            <tr class="hover:bg-surface-subtle/70">
                                <td class="whitespace-nowrap px-5 py-3 font-mono text-xs text-ink-muted">
                                    <a href="{{ route('stock-transactions.show', $compensation) }}" class="hover:text-accent hover:underline">
                                        #{{ $compensation->id }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-xs text-ink-muted">
                                    {{ $compensation->transaction_date->format('M j, Y g:i A') }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3">
                                    <x-stock-type-label :type="$compensation->type" />
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-mono text-xs font-semibold {{ $compIsIn ? 'text-accent' : 'text-danger' }}">
                                    {{ $compIsIn ? '+' : '-' }}{{ $compensation->quantity }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 font-mono text-xs text-ink-muted">
                                    {{ $compensation->reference_number ?: '—' }}
                                </td>
                                <td class="px-5 py-3 text-xs text-ink-muted">
                                    {{ $compensation->notes ?: '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <div class="rounded-md border border-line bg-surface-subtle px-4 py-3 text-xs text-ink-muted">
        Historical stock transactions cannot be edited or deleted. If a quantity or entry needs correction, record a compensating movement with an explanation.
    </div>
@endsection
