@props([
    'product' => null,
    'categories',
    'suppliers',
    'suggestedSku' => null,
])

@if ($categories->isEmpty() || $suppliers->isEmpty())
    <div role="alert" class="rounded-md border border-warning-border bg-warning-soft px-4 py-3 text-xs leading-relaxed text-warning">
        @if ($categories->isEmpty() && $suppliers->isEmpty())
            No categories or suppliers are registered yet. Please create at least one
            <a href="{{ route('categories.create') }}" class="font-semibold underline">category</a>
            and one
            <a href="{{ route('suppliers.create') }}" class="font-semibold underline">supplier</a>
            before adding products.
        @elseif ($categories->isEmpty())
            No categories are registered yet. Please
            <a href="{{ route('categories.create') }}" class="font-semibold underline">create a category</a>
            before adding products.
        @else
            No suppliers are registered yet. Please
            <a href="{{ route('suppliers.create') }}" class="font-semibold underline">create a supplier</a>
            before adding products.
        @endif
    </div>
@endif

<div class="space-y-6">
    <div class="space-y-4">
        <div>
            <h2 class="text-sm font-semibold text-ink">Product Identification &amp; Classification</h2>
            <p class="text-xs text-ink-muted">Core SKU details and catalog relationships.</p>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="name" class="block text-sm font-medium text-ink">
                    Product Name <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $product?->name) }}"
                    required
                    maxlength="180"
                    autofocus
                    placeholder="e.g. Galvanized Hex Bolt M10"
                    class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('name') ? 'border-danger' : 'border-line-strong' }}"
                >
                @error('name')
                    <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="sku" class="block text-sm font-medium text-ink">
                    SKU <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <div class="mt-1.5 flex items-center gap-2">
                    <input
                        id="sku"
                        name="sku"
                        type="text"
                        value="{{ old('sku', $product?->sku ?? $suggestedSku) }}"
                        required
                        maxlength="64"
                        placeholder="e.g. STK-4821-HXB"
                        class="block w-full rounded-md border bg-surface px-3 py-2 font-mono text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('sku') ? 'border-danger' : 'border-line-strong' }}"
                    >
                    <button
                        type="button"
                        data-generate-sku="sku"
                        class="shrink-0 rounded-md border border-line bg-surface-subtle px-3 py-2 text-xs font-medium text-ink transition-colors duration-150 hover:bg-surface"
                    >
                        Generate SKU
                    </button>
                </div>
                <p class="mt-1 text-xs text-ink-subtle">Enter a custom SKU or generate a unique catalog code automatically.</p>
                @error('sku')
                    <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="category_id" class="block text-sm font-medium text-ink">
                    Category <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <select
                    id="category_id"
                    name="category_id"
                    required
                    class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('category_id') ? 'border-danger' : 'border-line-strong' }}"
                >
                    <option value="">Select a category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $product?->category_id) === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')
                    <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="supplier_id" class="block text-sm font-medium text-ink">
                    Supplier <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <select
                    id="supplier_id"
                    name="supplier_id"
                    required
                    class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('supplier_id') ? 'border-danger' : 'border-line-strong' }}"
                >
                    <option value="">Select a supplier</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $product?->supplier_id) === (string) $supplier->id)>
                            {{ $supplier->name }}
                        </option>
                    @endforeach
                </select>
                @if ($product?->supplier?->trashed())
                    <p class="mt-1 text-xs text-warning">
                        Current supplier &ldquo;{{ $product->supplier->name }}&rdquo; is archived. Please select an active supplier before saving.
                    </p>
                @endif
                @error('supplier_id')
                    <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="description" class="block text-sm font-medium text-ink">
                    Description <span class="text-xs font-normal text-ink-subtle">(optional)</span>
                </label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    maxlength="5000"
                    placeholder="Specifications, unit packaging, or storage notes."
                    class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('description') ? 'border-danger' : 'border-line-strong' }}"
                >{{ old('description', $product?->description) }}</textarea>
                @error('description')
                    <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    <div class="space-y-4 border-t border-line pt-5">
        <div>
            <h2 class="text-sm font-semibold text-ink">Pricing (INR)</h2>
            <p class="text-xs text-ink-muted">Unit cost and catalog selling price in Indian Rupees (₹).</p>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div>
                <label for="purchase_price" class="block text-sm font-medium text-ink">
                    Purchase Price (₹) <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <div class="relative mt-1.5">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 font-mono text-sm text-ink-muted" aria-hidden="true">₹</span>
                    <input
                        id="purchase_price"
                        name="purchase_price"
                        type="number"
                        step="0.01"
                        min="0"
                        value="{{ old('purchase_price', $product !== null ? number_format((float) $product->purchase_price, 2, '.', '') : '') }}"
                        required
                        placeholder="0.00"
                        class="block w-full rounded-md border bg-surface py-2 pr-3 pl-7 font-mono text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('purchase_price') ? 'border-danger' : 'border-line-strong' }}"
                    >
                </div>
                @error('purchase_price')
                    <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="selling_price" class="block text-sm font-medium text-ink">
                    Selling Price (₹) <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <div class="relative mt-1.5">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 font-mono text-sm text-ink-muted" aria-hidden="true">₹</span>
                    <input
                        id="selling_price"
                        name="selling_price"
                        type="number"
                        step="0.01"
                        min="0"
                        value="{{ old('selling_price', $product !== null ? number_format((float) $product->selling_price, 2, '.', '') : '') }}"
                        required
                        placeholder="0.00"
                        class="block w-full rounded-md border bg-surface py-2 pr-3 pl-7 font-mono text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('selling_price') ? 'border-danger' : 'border-line-strong' }}"
                    >
                </div>
                @error('selling_price')
                    <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="low_stock_threshold" class="block text-sm font-medium text-ink">
                    Low Stock Threshold
                </label>
                <input
                    id="low_stock_threshold"
                    name="low_stock_threshold"
                    type="number"
                    step="1"
                    min="0"
                    value="{{ old('low_stock_threshold', $product?->low_stock_threshold ?? \App\Models\Product::DEFAULT_LOW_STOCK_THRESHOLD) }}"
                    placeholder="5"
                    class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 font-mono text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('low_stock_threshold') ? 'border-danger' : 'border-line-strong' }}"
                >
                <p class="mt-1 text-xs text-ink-subtle">Alert when non-zero stock reaches or falls below this limit.</p>
                @error('low_stock_threshold')
                    <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    <div class="rounded-md border border-line bg-surface-subtle px-3.5 py-2.5 text-xs text-ink-muted">
        @if ($product)
            Current on-hand quantity: <span class="font-mono font-medium text-ink">{{ $product->quantity }}</span>. Stock quantities cannot be edited here and are managed through Stock In and Stock Out transactions.
        @else
            New products start with <span class="font-mono font-medium text-ink">0</span> units on hand. Stock quantities will be updated through Stock In and Stock Out operations.
        @endif
    </div>
</div>
