@props([
    'action',
    'filters',
    'hasFilters' => false,
    'productOptions' => collect(),
    'categories' => collect(),
    'suppliers' => collect(),
    'types' => [],
    'showSearch' => true,
    'showDateRange' => false,
    'showProduct' => true,
    'showCategory' => true,
    'showSupplier' => true,
    'showType' => false,
    'showStockStatus' => false,
    'stockStatusOptions' => [],
])

<div class="space-y-3 border-b border-line px-5 py-4">
    <x-form-errors />

    <form method="GET" action="{{ $action }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
        @if ($showSearch)
            <div class="lg:col-span-3">
                <label for="report-search" class="mb-1 block text-xs font-medium text-ink-muted">Search Product / SKU</label>
                <input
                    id="report-search"
                    name="search"
                    type="search"
                    value="{{ old('search', $filters['search'] ?? '') }}"
                    placeholder="Name or SKU..."
                    class="block w-full rounded-md border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                >
            </div>
        @endif

        @if ($showProduct)
            <div class="lg:col-span-3">
                <label for="report-product" class="mb-1 block text-xs font-medium text-ink-muted">Product</label>
                <select
                    id="report-product"
                    name="product_id"
                    class="block w-full rounded-md border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                >
                    <option value="">All Products</option>
                    @foreach ($productOptions as $productOption)
                        <option value="{{ $productOption->id }}" @selected((string) old('product_id', $filters['product_id'] ?? '') === (string) $productOption->id)>
                            {{ $productOption->name }} ({{ $productOption->sku }}){{ $productOption->trashed() ? ' [Archived]' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        @if ($showCategory)
            <div class="lg:col-span-2">
                <label for="report-category" class="mb-1 block text-xs font-medium text-ink-muted">Category</label>
                <select
                    id="report-category"
                    name="category_id"
                    class="block w-full rounded-md border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                >
                    <option value="">All Categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $filters['category_id'] ?? '') === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        @if ($showSupplier)
            <div class="lg:col-span-2">
                <label for="report-supplier" class="mb-1 block text-xs font-medium text-ink-muted">Supplier</label>
                <select
                    id="report-supplier"
                    name="supplier_id"
                    class="block w-full rounded-md border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                >
                    <option value="">All Suppliers</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $filters['supplier_id'] ?? '') === (string) $supplier->id)>
                            {{ $supplier->name }}{{ $supplier->trashed() ? ' [Archived]' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        @if ($showType)
            <div class="lg:col-span-2">
                <label for="report-type" class="mb-1 block text-xs font-medium text-ink-muted">Transaction Type</label>
                <select
                    id="report-type"
                    name="type"
                    class="block w-full rounded-md border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                >
                    <option value="">All Types</option>
                    @foreach ($types as $typeOption)
                        <option value="{{ $typeOption->value }}" @selected((string) old('type', $filters['type'] ?? '') === $typeOption->value)>
                            {{ $typeOption->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        @if ($showStockStatus)
            <div class="lg:col-span-2">
                <label for="report-stock-status" class="mb-1 block text-xs font-medium text-ink-muted">Stock Status</label>
                <select
                    id="report-stock-status"
                    name="stock_status"
                    class="block w-full rounded-md border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                >
                    @foreach ($stockStatusOptions as $value => $label)
                        <option value="{{ $value }}" @selected((string) old('stock_status', $filters['stock_status'] ?? 'all') === (string) $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        @if ($showDateRange)
            <div class="lg:col-span-2">
                <label for="report-date-from" class="mb-1 block text-xs font-medium text-ink-muted">From Date</label>
                <input
                    id="report-date-from"
                    name="date_from"
                    type="date"
                    value="{{ old('date_from', $filters['date_from'] ?? '') }}"
                    class="block w-full rounded-md border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                >
            </div>

            <div class="lg:col-span-2">
                <label for="report-date-to" class="mb-1 block text-xs font-medium text-ink-muted">To Date</label>
                <input
                    id="report-date-to"
                    name="date_to"
                    type="date"
                    value="{{ old('date_to', $filters['date_to'] ?? '') }}"
                    class="block w-full rounded-md border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                >
            </div>
        @endif

        <div class="flex items-center gap-2 lg:col-span-2">
            <button
                type="submit"
                class="rounded-md bg-accent px-3.5 py-1.5 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover"
            >
                Apply Filters
            </button>

            @if ($hasFilters)
                <a
                    href="{{ $action }}"
                    class="rounded-md border border-line bg-surface-subtle px-3 py-1.5 text-sm font-medium text-ink-muted transition-colors duration-150 hover:text-ink"
                >
                    Reset
                </a>
            @endif
        </div>
    </form>
</div>
