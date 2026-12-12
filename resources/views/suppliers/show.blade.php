@extends('layouts.app')

@section('title', $supplier->name)
@section('breadcrumb', 'Suppliers / ' . $supplier->name)

@section('content')
    <x-page-header
        :title="$supplier->name"
        :description="$supplier->company_name ?: 'Vendor profile and supplied catalog items.'"
    >
        <x-slot:actions>
            <a
                href="{{ route('suppliers.index') }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Back to Suppliers
            </a>
            @if ($supplier->trashed())
                <form
                    method="POST"
                    action="{{ route('suppliers.restore', $supplier) }}"
                    data-confirm-title="Confirm Restore"
                    data-confirm-button="Restore"
                    data-confirm-variant="accent"
                    data-confirm-delete="Restore supplier &ldquo;{{ $supplier->name }}&rdquo;? It will become active again for new products and stock receipts."
                    class="inline"
                >
                    @csrf
                    @method('PATCH')
                    <button
                        type="submit"
                        class="inline-flex items-center rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover"
                    >
                        Restore Supplier
                    </button>
                </form>
            @else
                <a
                    href="{{ route('suppliers.edit', $supplier) }}"
                    class="inline-flex items-center rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover"
                >
                    Edit Supplier
                </a>
                <form
                    method="POST"
                    action="{{ route('suppliers.destroy', $supplier) }}"
                    data-confirm-title="Confirm Archive"
                    data-confirm-button="Archive"
                    data-confirm-delete="Archive supplier &ldquo;{{ $supplier->name }}&rdquo;? Archived suppliers cannot be selected for new transactions, while historical records remain intact."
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

    <section aria-labelledby="supplier-details-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        <div class="border-b border-line px-5 py-4">
            <h2 id="supplier-details-heading" class="text-sm font-semibold text-ink">Supplier Details</h2>
        </div>

        <dl class="grid grid-cols-1 divide-y divide-line sm:grid-cols-2 sm:divide-y-0">
            <div class="border-line px-5 py-4 sm:border-r sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Supplier Name</dt>
                <dd class="mt-1 flex flex-wrap items-center gap-2 text-sm font-medium text-ink">
                    <span>{{ $supplier->name }}</span>
                    @if ($supplier->trashed())
                        <x-archived-badge />
                    @endif
                </dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Company Name</dt>
                <dd class="mt-1 text-sm text-ink">{{ $supplier->company_name ?: '—' }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-r sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Email Address</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ $supplier->email ?: '—' }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Phone Number</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ $supplier->phone ?: '—' }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-r sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Contact Person</dt>
                <dd class="mt-1 text-sm text-ink">{{ $supplier->contact_person ?: '—' }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Supplied Products</dt>
                <dd class="mt-1 font-mono text-sm text-ink">{{ $supplier->products_count }}</dd>
            </div>
            <div class="border-line px-5 py-4 sm:col-span-2 sm:border-b">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Address</dt>
                <dd class="mt-1 whitespace-pre-line text-sm leading-relaxed text-ink">
                    {{ $supplier->address ?: 'No address recorded.' }}
                </dd>
            </div>
            <div class="border-line px-5 py-4 sm:border-r">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Sourcing Notes</dt>
                <dd class="mt-1 whitespace-pre-line text-sm leading-relaxed text-ink">
                    {{ $supplier->notes ?: 'No notes recorded.' }}
                </dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium uppercase tracking-wider text-ink-muted">Last Updated</dt>
                <dd class="mt-1 text-sm text-ink">{{ $supplier->updated_at->format('M j, Y \a\t g:i A') }}</dd>
            </div>
        </dl>
    </section>

    @if ($supplier->trashed())
        <div class="rounded-md border border-line-strong bg-surface-subtle px-4 py-3 text-sm text-ink-muted">
            This supplier is archived (archived on {{ $supplier->deleted_at->format('M j, Y \a\t g:i A') }}) and cannot be selected for new products or stock-in receipts. Historical stock transactions and product links remain preserved.
        </div>
    @elseif ($supplier->products_count > 0)
        <div class="rounded-md border border-line bg-surface-subtle px-4 py-3 text-sm text-ink-muted">
            This supplier is linked to {{ $supplier->products_count }} active {{ \Illuminate\Support\Str::plural('product', $supplier->products_count) }}. Archiving hides it from new selections while preserving existing product references and transaction history.
        </div>
    @endif

    <section aria-labelledby="supplier-products-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        <div class="border-b border-line px-5 py-4">
            <h2 id="supplier-products-heading" class="text-sm font-semibold text-ink">Supplied Products</h2>
            <p class="text-xs text-ink-muted">Catalog SKUs linked to this supplier.</p>
        </div>

        @if ($products->isEmpty())
            <x-empty-state
                heading="No products linked yet"
                description="Products supplied by this vendor will display here once assigned in the product catalog."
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
                            <th scope="col" class="px-5 py-3">Category</th>
                            <th scope="col" class="px-5 py-3 text-right">On Hand</th>
                            <th scope="col" class="px-5 py-3 text-right">Purchase Price</th>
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
                                <td class="px-5 py-3 text-ink-muted">{{ $product->category?->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-right font-mono text-xs text-ink">{{ $product->quantity }}</td>
                                <td class="px-5 py-3 text-right font-mono text-xs text-ink">{{ \App\Support\Currency::format($product->purchase_price) }}</td>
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
