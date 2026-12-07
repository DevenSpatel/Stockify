@extends('layouts.app')

@section('title', $category->name)
@section('breadcrumb', 'Categories / ' . $category->name)

@section('content')
    <x-page-header
        :title="$category->name"
        description="Category metadata and assigned catalog products."
    >
        <x-slot:actions>
            <a
                href="{{ route('categories.index') }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Back to Categories
            </a>
            <a
                href="{{ route('categories.edit', $category) }}"
                class="inline-flex items-center rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover"
            >
                Edit Category
            </a>
            <form
                method="POST"
                action="{{ route('categories.destroy', $category) }}"
                data-confirm-delete="Delete category &ldquo;{{ $category->name }}&rdquo;? This action cannot be undone."
                class="inline"
            >
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    class="inline-flex items-center rounded-md border border-danger-border bg-danger-soft px-3.5 py-2 text-sm font-medium text-danger transition-colors duration-150 hover:bg-danger hover:text-white"
                >
                    Delete
                </button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <section aria-labelledby="category-details-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        <div class="border-b border-line px-5 py-4">
            <h2 id="category-details-heading" class="text-sm font-semibold text-ink">Category Details</h2>
        </div>

        <dl class="grid grid-cols-1 divide-y divide-line sm:grid-cols-2 sm:divide-y-0">
            <div class="border-line px-5 py-4 sm:border-r sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Name</dt>
                <dd class="mt-1 text-sm font-medium text-ink">{{ $category->name }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Slug</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ $category->slug }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-r sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Assigned Products</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ $category->products_count }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Last Updated</dt>
                <dd class="mt-1 text-sm text-ink">{{ $category->updated_at->format('M j, Y \a\t g:i A') }}</dd>
            </div>
            <div class="px-5 py-4 sm:col-span-2">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Description</dt>
                <dd class="mt-1 text-sm leading-relaxed text-ink">
                    {{ $category->description ?: 'No description provided.' }}
                </dd>
            </div>
        </dl>
    </section>

    @if ($category->products_count > 0)
        <div class="rounded-md border border-warning-border bg-warning-soft px-4 py-3 text-sm text-warning">
            This category currently has {{ $category->products_count }} assigned {{ \Illuminate\Support\Str::plural('product', $category->products_count) }} and cannot be deleted until those products are reassigned or removed.
        </div>
    @endif

    <section aria-labelledby="category-products-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        <div class="border-b border-line px-5 py-4">
            <h2 id="category-products-heading" class="text-sm font-semibold text-ink">Assigned Products</h2>
            <p class="text-xs text-ink-muted">Catalog SKUs currently linked to this category.</p>
        </div>

        @if ($products->isEmpty())
            <x-empty-state
                heading="No products assigned yet"
                description="Products linked to this category will appear here once assigned in the product catalog."
            >
                <x-slot:icon>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                        <path d="m3.3 7 8.7 5 8.7-5" />
                        <path d="M12 22V12" />
                    </svg>
                </x-slot:icon>
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-surface-subtle text-xs font-medium uppercase tracking-wider text-ink-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3">SKU</th>
                            <th scope="col" class="px-5 py-3">Product</th>
                            <th scope="col" class="px-5 py-3">Supplier</th>
                            <th scope="col" class="px-5 py-3 text-right">On Hand</th>
                            <th scope="col" class="px-5 py-3 text-right">Selling Price</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($products as $product)
                            <tr>
                                <td class="px-5 py-3 font-mono text-xs text-ink-muted">{{ $product->sku }}</td>
                                <td class="px-5 py-3 font-medium text-ink">
                                    <a href="{{ route('products.show', $product) }}" class="hover:text-accent hover:underline">
                                        {{ $product->name }}
                                    </a>
                                </td>
                                <td class="px-5 py-3 text-ink-muted">{{ $product->supplier?->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-right font-mono text-xs text-ink">{{ $product->quantity }}</td>
                                <td class="px-5 py-3 text-right font-mono text-xs text-ink">{{ \App\Support\Currency::format($product->selling_price) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($products->hasPages())
                <div class="border-t border-line px-5 py-3.5">
                    {{ $products->links() }}
                </div>
            @endif
        @endif
    </section>
@endsection
