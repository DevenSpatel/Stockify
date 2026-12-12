@extends('layouts.app')

@section('title', 'Products')
@section('breadcrumb', 'Products')

@section('content')
    <x-page-header
        title="Products"
        description="Manage catalog SKUs, category and supplier assignments, pricing, and available stock."
    >
        <x-slot:actions>
            <a
                href="{{ route('products.create') }}"
                class="inline-flex items-center gap-1.5 rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-1"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14" />
                    <path d="M12 5v14" />
                </svg>
                <span>Add Product</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <section aria-labelledby="products-directory-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        <div class="space-y-4 border-b border-line px-5 py-4">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 id="products-directory-heading" class="text-sm font-semibold text-ink">Product Catalog</h2>
                    <p class="text-xs text-ink-muted">
                        {{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}
                        @if ($search !== '')
                            matching &ldquo;{{ $search }}&rdquo;
                        @endif
                    </p>
                </div>
            </div>

            <form method="GET" action="{{ route('products.index') }}" class="grid grid-cols-1 gap-2.5 sm:grid-cols-12 sm:items-center">
                <div class="relative sm:col-span-3">
                    <label for="product-search" class="sr-only">Search products by name or SKU</label>
                    <input
                        id="product-search"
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

                <div class="sm:col-span-2">
                    <label for="category-filter" class="sr-only">Filter by category</label>
                    <select
                        id="category-filter"
                        name="category_id"
                        class="block w-full rounded-md border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                    >
                        <option value="">All Categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($selectedCategoryId === $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <label for="supplier-filter" class="sr-only">Filter by supplier</label>
                    <select
                        id="supplier-filter"
                        name="supplier_id"
                        class="block w-full rounded-md border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                    >
                        <option value="">All Suppliers</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected($selectedSupplierId === $supplier->id)>
                                {{ $supplier->name }}{{ $supplier->trashed() ? ' (Archived)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="product-status-filter" class="sr-only">Filter by archive status</label>
                    <select
                        id="product-status-filter"
                        name="status"
                        class="block w-full rounded-md border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                    >
                        <option value="all" @selected($selectedStatus === 'all')>All Statuses</option>
                        <option value="active" @selected($selectedStatus === 'active')>Active</option>
                        <option value="archived" @selected($selectedStatus === 'archived')>Archived</option>
                    </select>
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
                            href="{{ route('products.index') }}"
                            class="rounded-md border border-line bg-surface-subtle px-3 py-1.5 text-sm font-medium text-ink-muted transition-colors duration-150 hover:text-ink"
                        >
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        @if ($products->isEmpty())
            @if ($hasFilters)
                <x-empty-state
                    heading="No matching products"
                    description="No products matched your search or filter selections. Try adjusting your criteria or clearing filters."
                >
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                    </x-slot:icon>
                    <x-slot:actions>
                        <a
                            href="{{ route('products.index') }}"
                            class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                        >
                            Clear Filters
                        </a>
                    </x-slot:actions>
                </x-empty-state>
            @else
                <x-empty-state
                    heading="No products added yet"
                    description="Register catalog SKUs with their category, supplier, purchase price, and selling price."
                >
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m7.5 4.27 9 5.15" />
                            <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                            <path d="m3.3 7 8.7 5 8.7-5" />
                            <path d="M12 22V12" />
                        </svg>
                    </x-slot:icon>
                    <x-slot:actions>
                        <a
                            href="{{ route('products.create') }}"
                            class="inline-flex items-center rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover"
                        >
                            Add Product
                        </a>
                    </x-slot:actions>
                </x-empty-state>
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-surface-subtle text-xs font-medium uppercase tracking-wider text-ink-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3">SKU</th>
                            <th scope="col" class="px-5 py-3">Product Name</th>
                            <th scope="col" class="px-5 py-3">Category</th>
                            <th scope="col" class="px-5 py-3">Supplier</th>
                            <th scope="col" class="px-5 py-3 text-right">Purchase Price</th>
                            <th scope="col" class="px-5 py-3 text-right">Selling Price</th>
                            <th scope="col" class="px-5 py-3 text-right">Available Qty</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($products as $product)
                            <tr class="transition-colors duration-150 hover:bg-surface-subtle/70 {{ $product->trashed() ? 'bg-surface-subtle/40' : '' }}">
                                <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-ink-muted">
                                    {{ $product->sku }}
                                </td>
                                <td class="px-5 py-3.5 font-medium text-ink">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <a href="{{ route('products.show', $product) }}" class="hover:text-accent hover:underline">
                                            {{ $product->name }}
                                        </a>
                                        @if ($product->trashed())
                                            <x-archived-badge />
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-ink-muted">
                                    {{ $product->category?->name ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-ink-muted">
                                    @if ($product->supplier)
                                        {{ $product->supplier->name }}@if ($product->supplier->trashed()) <span class="text-xs text-ink-subtle">(Archived)</span>@endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs text-ink">
                                    {{ \App\Support\Currency::format($product->purchase_price) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs text-ink">
                                    {{ \App\Support\Currency::format($product->selling_price) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs text-ink">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <span>{{ $product->quantity }}</span>
                                        @if (! $product->trashed() && ($product->isOutOfStock() || $product->isLowStock()))
                                            <x-stock-status-label :product="$product" />
                                        @endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('products.show', $product) }}"
                                            class="rounded-md border border-line bg-surface px-2.5 py-1 text-xs font-medium text-ink-muted transition-colors duration-150 hover:bg-surface-subtle hover:text-ink"
                                        >
                                            View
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
                                                    class="rounded-md border border-accent-border bg-accent-soft px-2.5 py-1 text-xs font-medium text-accent transition-colors duration-150 hover:bg-accent hover:text-white"
                                                >
                                                    Restore
                                                </button>
                                            </form>
                                        @else
                                            <a
                                                href="{{ route('products.edit', $product) }}"
                                                class="rounded-md border border-line bg-surface px-2.5 py-1 text-xs font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                                            >
                                                Edit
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
                                                    class="rounded-md border border-warning-border bg-warning-soft px-2.5 py-1 text-xs font-medium text-warning transition-colors duration-150 hover:bg-danger hover:border-danger hover:text-white"
                                                >
                                                    Archive
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($products->hasPages())
                <div class="border-t border-line bg-surface px-5 py-3.5">
                    {{ $products->links() }}
                </div>
            @endif
        @endif
    </section>
@endsection
