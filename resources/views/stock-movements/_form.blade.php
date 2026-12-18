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
    $fallbackSupplierId = ($effectiveProduct?->supplier && ! $effectiveProduct->supplier->trashed())
        ? $effectiveProduct->supplier_id
        : null;
    $effectiveSupplierId = old('supplier_id', $selectedSupplierId ?? $fallbackSupplierId);
    $effectiveCorrectingId = old('corrected_transaction_id', $correctingTransaction?->id);

    $islandProps = [
        'mode' => $mode,
        'products' => $products->map(static fn ($product): array => [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'quantity' => (int) $product->quantity,
            'supplier_id' => $product->supplier_id,
            'supplier_archived' => $product->supplier?->trashed() ?? false,
        ])->values()->all(),
        'suppliers' => $isStockIn
            ? $suppliers->map(static fn ($supplier): array => [
                'id' => $supplier->id,
                'name' => $supplier->name,
            ])->values()->all()
            : [],
        'initialValues' => [
            'product_id' => $effectiveProductId !== null ? (string) $effectiveProductId : '',
            'supplier_id' => $effectiveSupplierId !== null ? (string) $effectiveSupplierId : '',
            'quantity' => (string) old('quantity', ''),
            'reference_number' => (string) old('reference_number', $defaultReferenceNumber ?? ''),
            'transaction_date' => (string) old('transaction_date', $defaultTransactionDate),
            'notes' => (string) old('notes', $defaultNotes ?? ''),
        ],
        'isCorrecting' => (bool) $effectiveCorrectingId,
        'errors' => [
            'product_id' => $errors->first('product_id') ?: null,
            'supplier_id' => $errors->first('supplier_id') ?: null,
            'quantity' => $errors->first('quantity') ?: null,
            'reference_number' => $errors->first('reference_number') ?: null,
            'transaction_date' => $errors->first('transaction_date') ?: null,
            'notes' => $errors->first('notes') ?: null,
        ],
    ];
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

<div data-vue-island="StockMovementForm">
    <script type="application/json" data-vue-props>@json($islandProps)</script>
</div>
