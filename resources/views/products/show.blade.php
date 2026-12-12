@extends('layouts.app')

@section('title', $product->name)
@section('breadcrumb', 'Products / ' . $product->name)

@section('content')
    <x-page-header
        :title="$product->name"
        :description="'SKU: ' . $product->sku"
    >
        <x-slot:actions>
            <a
                href="{{ route('products.index') }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Back to Products
            </a>
            @if ($product->trashed())
                <form
                    method="POST"
                    action="{{ route('products.restore', $product) }}"
                    data-confirm-title="Confirm Restore"
                    data-confirm-button="Restore"
                    data-confirm-variant="accent"
                    data-confirm-delete="Restore product &ldquo;{{ $product->name }}&rdquo; ({{ $product->sku }})? It will become active again for catalog and stock operations."
                    class="inline"
                >
                    @csrf
                    @method('PATCH')
                    <button
                        type="submit"
                        class="inline-flex items-center rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover"
                    >
                        Restore Product
                    </button>
                </form>
            @else
                <a
                    href="{{ route('stock-in.index', ['product_id' => $product->id]) }}"
                    class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                >
                    Stock In
                </a>
                <a
                    href="{{ route('stock-out.index', ['product_id' => $product->id]) }}"
                    class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                >
                    Stock Out
                </a>
                <a
                    href="{{ route('products.edit', $product) }}"
                    class="inline-flex items-center rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover"
                >
                    Edit Product
                </a>
                <form
                    method="POST"
                    action="{{ route('products.destroy', $product) }}"
                    data-confirm-title="Confirm Archive"
                    data-confirm-button="Archive"
                    data-confirm-delete="Archive product &ldquo;{{ $product->name }}&rdquo; ({{ $product->sku }})? Archived products cannot be used in new stock movements, while past transaction history stays intact."
                    class="inline"
                >
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="inline-flex items-center rounded-md border border-warning-border bg-warning-soft px-3.5 py-2 text-sm font-medium text-warning transition-colors duration-150 hover:border-danger hover:bg-danger hover:text-white"
                    >
                        Archive
                    </button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <section aria-labelledby="product-details-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        <div class="border-b border-line px-5 py-4">
            <h2 id="product-details-heading" class="text-sm font-semibold text-ink">Product Details</h2>
        </div>

        <dl class="grid grid-cols-1 divide-y divide-line sm:grid-cols-2 sm:divide-y-0">
            <div class="border-line px-5 py-4 sm:border-r sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Product Name</dt>
                <dd class="mt-1 flex flex-wrap items-center gap-2 text-sm font-medium text-ink">
                    <span>{{ $product->name }}</span>
                    @if ($product->trashed())
                        <x-archived-badge />
                    @endif
                </dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">SKU</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ $product->sku }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-r sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Category</dt>
                <dd class="mt-1 text-sm text-ink">
                    @if ($product->category)
                        <a href="{{ route('categories.show', $product->category) }}" class="hover:text-accent hover:underline">
                            {{ $product->category->name }}
                        </a>
                    @else
                        <span class="text-ink-subtle">&mdash;</span>
                    @endif
                </dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Supplier</dt>
                <dd class="mt-1 text-sm text-ink">
                    @if ($product->supplier)
                        <a href="{{ route('suppliers.show', $product->supplier) }}" class="hover:text-accent hover:underline">
                            {{ $product->supplier->name }}
                        </a>
                        @if ($product->supplier->trashed())
                            <x-archived-badge class="ml-1.5" />
                        @endif
                    @else
                        <span class="text-ink-subtle">&mdash;</span>
                    @endif
                </dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-r sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Purchase Price</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ \App\Support\Currency::format($product->purchase_price) }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Selling Price</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ \App\Support\Currency::format($product->selling_price) }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-r sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Current Quantity</dt>
                <dd class="mt-1 flex items-center gap-2.5">
                    <span class="font-mono text-sm font-medium text-ink">{{ $product->quantity }}</span>
                    <x-stock-status-label :product="$product" />
                </dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Low Stock Threshold</dt>
                <dd class="mt-1.5">
                    @if ($product->trashed())
                        <span class="font-mono text-sm text-ink">{{ $product->low_stock_threshold }}</span>
                    @else
                        <form method="POST" action="{{ route('products.threshold.update', $product) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <label for="threshold-input" class="sr-only">Low stock threshold</label>
                            <input
                                id="threshold-input"
                                name="low_stock_threshold"
                                type="number"
                                min="0"
                                step="1"
                                required
                                value="{{ old('low_stock_threshold', $product->low_stock_threshold) }}"
                                class="w-24 rounded-md border bg-surface px-2.5 py-1 font-mono text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('low_stock_threshold') ? 'border-danger' : 'border-line-strong' }}"
                            >
                            <button
                                type="submit"
                                class="rounded-md border border-line bg-surface-subtle px-2.5 py-1 text-xs font-medium text-ink transition-colors duration-150 hover:bg-surface"
                            >
                                Update Threshold
                            </button>
                        </form>
                        @error('low_stock_threshold')
                            <p class="mt-1 text-xs font-medium text-danger">{{ $message }}</p>
                        @enderror
                    @endif
                </dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-r sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Inventory Purchase Value</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ \App\Support\Currency::format((float) $product->quantity * (float) $product->purchase_price) }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Recorded Stock Transactions</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ $product->stock_transactions_count }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:col-span-2 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Description</dt>
                <dd class="mt-1 whitespace-pre-line text-sm leading-relaxed text-ink">
                    {{ $product->description ?: 'No description provided.' }}
                </dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-r">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Created Date</dt>
                <dd class="mt-1 text-sm text-ink">{{ $product->created_at->format('M j, Y \a\t g:i A') }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Last Updated</dt>
                <dd class="mt-1 text-sm text-ink">{{ $product->updated_at->format('M j, Y \a\t g:i A') }}</dd>
            </div>
        </dl>
    </section>

    @if ($product->trashed())
        <div class="rounded-md border border-line-strong bg-surface-subtle px-4 py-3 text-sm text-ink-muted">
            This product is archived (archived on {{ $product->deleted_at->format('M j, Y \a\t g:i A') }}) and cannot be selected for new stock-in or stock-out movements. Restore it to resume inventory operations.
        </div>
    @elseif ((int) $product->quantity > 0)
        <div class="rounded-md border border-warning-border bg-warning-soft px-4 py-3 text-sm text-warning">
            This product currently has {{ $product->quantity }} {{ \Illuminate\Support\Str::plural('unit', $product->quantity) }} in stock and cannot be archived until its stock quantity reaches zero.
        </div>
    @endif

    <section aria-labelledby="product-movements-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        <div class="flex flex-col gap-1 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 id="product-movements-heading" class="text-sm font-semibold text-ink">Recent Stock Movements</h2>
                <p class="text-xs text-ink-muted">Latest inventory receipts and dispatches recorded for {{ $product->sku }}.</p>
            </div>
            <a href="{{ route('stock-transactions.index', ['search' => $product->sku]) }}" class="text-xs font-medium text-accent hover:text-accent-hover">
                View All History &rarr;
            </a>
        </div>

        @if ($recentTransactions->isEmpty())
            <x-empty-state
                heading="No stock movements recorded"
                description="Use Stock In or Stock Out to record inventory movements for this product."
            />
        @else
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
                        @foreach ($recentTransactions as $transaction)
                            @php
                                $isStockIn = $transaction->type === \App\StockTransactionType::StockIn;
                            @endphp
                            <tr class="hover:bg-surface-subtle/70">
                                <td class="whitespace-nowrap px-5 py-3 font-mono text-xs text-ink-muted">
                                    <a href="{{ route('stock-transactions.show', $transaction) }}" class="hover:text-accent hover:underline">
                                        #{{ $transaction->id }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-xs text-ink-muted">
                                    {{ $transaction->transaction_date->format('M j, Y g:i A') }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3">
                                    <x-stock-type-label :type="$transaction->type" />
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-mono text-xs font-semibold {{ $isStockIn ? 'text-accent' : 'text-danger' }}">
                                    {{ $isStockIn ? '+' : '-' }}{{ $transaction->quantity }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 font-mono text-xs text-ink-muted">
                                    {{ $transaction->reference_number ?: '—' }}
                                </td>
                                <td class="max-w-xs truncate px-5 py-3 text-xs text-ink-muted">
                                    {{ $transaction->notes ?: '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
