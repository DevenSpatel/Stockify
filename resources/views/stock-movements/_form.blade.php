@props([
    'mode',
    'products',
    'suppliers' => collect(),
    'selectedProductId' => null,
    'selectedSupplierId' => null,
    'correctingTransaction' => null,
    'submissionToken',
    'defaultTransactionDate',
    'defaultReferenceNumber' => null,
    'defaultNotes' => null,
])

@php
    $isStockIn = $mode === 'stock_in';
    $effectiveProductId = old('product_id', $selectedProductId);
    $effectiveProduct = $effectiveProductId !== null && $effectiveProductId !== ''
        ? $products->firstWhere('id', (int) $effectiveProductId)
        : null;
    $effectiveSupplierId = old('supplier_id', $selectedSupplierId ?? $effectiveProduct?->supplier_id);
    $effectiveCorrectingId = old('corrected_transaction_id', $correctingTransaction?->id);
@endphp

<input type="hidden" name="_submission_token" value="{{ $submissionToken }}">

@if ($effectiveCorrectingId)
    <input type="hidden" name="corrected_transaction_id" value="{{ $effectiveCorrectingId }}">
@endif

@if ($correctingTransaction)
    <div role="status" class="rounded-md border border-warning-border bg-warning-soft px-4 py-3 text-xs leading-relaxed text-warning">
        <p class="font-semibold">
            Compensating Movement for Transaction #{{ $correctingTransaction->id }}
        </p>
        <p class="mt-0.5">
            Original record: {{ $correctingTransaction->type->label() }} of
            <span class="font-mono font-medium">{{ $correctingTransaction->quantity }}</span>
            units for
            <span class="font-medium">{{ $correctingTransaction->product?->name }}</span>
            ({{ $correctingTransaction->product?->sku }}).
            Provide an explanation in the notes field below. Historical records are preserved unchanged.
        </p>
    </div>
@endif

@if ($products->isEmpty() || ($isStockIn && $suppliers->isEmpty()))
    <div role="alert" class="rounded-md border border-warning-border bg-warning-soft px-4 py-3 text-xs leading-relaxed text-warning">
        @if ($products->isEmpty())
            No products are registered yet. Please
            <a href="{{ route('products.create') }}" class="font-semibold underline">add a product</a>
            before recording stock movements.
        @else
            No suppliers are registered yet. Please
            <a href="{{ route('suppliers.create') }}" class="font-semibold underline">add a supplier</a>
            before recording inbound stock.
        @endif
    </div>
@endif

<div class="space-y-6">
    <div class="space-y-4">
        <div>
            <h2 class="text-sm font-semibold text-ink">Product &amp; Stock Balance</h2>
            <p class="text-xs text-ink-muted">
                {{ $isStockIn ? 'Select the SKU receiving inbound inventory.' : 'Select the SKU being dispatched and verify available stock before confirming.' }}
            </p>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="product_id" class="block text-sm font-medium text-ink">
                    Product <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <select
                    id="product_id"
                    name="product_id"
                    required
                    data-product-select
                    class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('product_id') ? 'border-danger' : 'border-line-strong' }}"
                >
                    <option value="">Select a product</option>
                    @foreach ($products as $product)
                        <option
                            value="{{ $product->id }}"
                            data-stock="{{ $product->quantity }}"
                            data-sku="{{ $product->sku }}"
                            data-name="{{ $product->name }}"
                            data-supplier-id="{{ $product->supplier_id ?? '' }}"
                            @selected((string) $effectiveProductId === (string) $product->id)
                        >
                            {{ $product->name }} ({{ $product->sku }}) — {{ $isStockIn ? 'Current' : 'Available' }}: {{ $product->quantity }}
                        </option>
                    @endforeach
                </select>
                @error('product_id')
                    <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div
                class="sm:col-span-2 rounded-md border border-line bg-surface-subtle px-4 py-3"
                data-stock-panel
                data-movement-mode="{{ $mode }}"
            >
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">
                            {{ $isStockIn ? 'Current Stock on Hand' : 'Available Stock' }}
                        </p>
                        <p class="mt-0.5 text-xs text-ink-muted" data-stock-product-label>
                            @if ($effectiveProduct)
                                {{ $effectiveProduct->name }} ({{ $effectiveProduct->sku }})
                            @else
                                Select a product to inspect live stock balance.
                            @endif
                        </p>
                    </div>

                    <div class="flex items-baseline gap-4">
                        <div class="text-left sm:text-right">
                            <span class="block text-[11px] uppercase tracking-wider text-ink-subtle">On Hand</span>
                            <span class="font-mono text-lg font-semibold text-ink" data-stock-current>
                                {{ $effectiveProduct !== null ? $effectiveProduct->quantity : '—' }}
                            </span>
                        </div>
                        <div class="border-l border-line pl-4 text-left sm:text-right">
                            <span class="block text-[11px] uppercase tracking-wider text-ink-subtle">After Movement</span>
                            <span class="font-mono text-lg font-semibold text-ink" data-stock-projected>
                                —
                            </span>
                        </div>
                    </div>
                </div>

                <p class="mt-2 hidden text-xs font-medium text-danger" data-stock-warning role="alert"></p>
            </div>
        </div>
    </div>

    <div class="space-y-4 border-t border-line pt-5">
        <div>
            <h2 class="text-sm font-semibold text-ink">Movement Details</h2>
            <p class="text-xs text-ink-muted">
                {{ $isStockIn ? 'Specify incoming quantity, supplier source, reference, and receipt timestamp.' : 'Specify outgoing quantity, dispatch reference, and movement timestamp.' }}
            </p>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="quantity" class="block text-sm font-medium text-ink">
                    {{ $isStockIn ? 'Incoming Quantity' : 'Outgoing Quantity' }} <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <input
                    id="quantity"
                    name="quantity"
                    type="number"
                    min="1"
                    step="1"
                    value="{{ old('quantity') }}"
                    required
                    data-quantity-input
                    placeholder="Enter whole units (e.g. 25)"
                    class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 font-mono text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('quantity') ? 'border-danger' : 'border-line-strong' }}"
                >
                @error('quantity')
                    <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            @if ($isStockIn)
                <div>
                    <label for="supplier_id" class="block text-sm font-medium text-ink">
                        Supplier <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="supplier_id"
                        name="supplier_id"
                        required
                        data-supplier-select
                        class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('supplier_id') ? 'border-danger' : 'border-line-strong' }}"
                    >
                        <option value="">Select a supplier</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string) $effectiveSupplierId === (string) $supplier->id)>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('supplier_id')
                        <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <div>
                <label for="reference_number" class="block text-sm font-medium text-ink">
                    Reference Number <span class="text-xs font-normal text-ink-subtle">(optional)</span>
                </label>
                <input
                    id="reference_number"
                    name="reference_number"
                    type="text"
                    maxlength="100"
                    value="{{ old('reference_number', $defaultReferenceNumber) }}"
                    placeholder="{{ $isStockIn ? 'e.g. PO-2026-0142' : 'e.g. DSP-2026-0089' }}"
                    class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 font-mono text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('reference_number') ? 'border-danger' : 'border-line-strong' }}"
                >
                @error('reference_number')
                    <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="{{ $isStockIn ? '' : 'sm:col-span-2 sm:max-w-sm' }}">
                <label for="transaction_date" class="block text-sm font-medium text-ink">
                    Transaction Date <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <input
                    id="transaction_date"
                    name="transaction_date"
                    type="datetime-local"
                    value="{{ old('transaction_date', $defaultTransactionDate) }}"
                    required
                    class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 font-mono text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('transaction_date') ? 'border-danger' : 'border-line-strong' }}"
                >
                @error('transaction_date')
                    <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="notes" class="block text-sm font-medium text-ink">
                    Notes
                    @if ($effectiveCorrectingId)
                        <span class="text-danger" aria-hidden="true">*</span>
                    @else
                        <span class="text-xs font-normal text-ink-subtle">(optional)</span>
                    @endif
                </label>
                <textarea
                    id="notes"
                    name="notes"
                    rows="3"
                    maxlength="2000"
                    @if ($effectiveCorrectingId) required @endif
                    placeholder="{{ $isStockIn ? 'Delivery condition, invoice details, or receiving remarks.' : 'Dispatch destination, fulfillment order, or adjustment reason.' }}"
                    class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('notes') ? 'border-danger' : 'border-line-strong' }}"
                >{{ old('notes', $defaultNotes) }}</textarea>
                @error('notes')
                    <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    <div class="rounded-md border border-line bg-surface-subtle px-3.5 py-2.5 text-xs text-ink-muted">
        Stock calculations are verified and locked atomically on the server. Recorded transactions are immutable and cannot be edited or deleted.
    </div>
</div>
