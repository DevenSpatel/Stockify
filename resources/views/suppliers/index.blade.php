@extends('layouts.app')

@section('title', 'Suppliers')
@section('breadcrumb', 'Suppliers')

@section('content')
    <x-page-header
        title="Suppliers"
        description="Maintain vendor profiles, company details, and replenishment contacts."
    >
        <x-slot:actions>
            <a
                href="{{ route('suppliers.create') }}"
                class="inline-flex items-center gap-1.5 rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-1"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14" />
                    <path d="M12 5v14" />
                </svg>
                <span>Add Supplier</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <section aria-labelledby="suppliers-directory-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 id="suppliers-directory-heading" class="text-sm font-semibold text-ink">Supplier Directory</h2>
                <p class="text-xs text-ink-muted">
                    {{ $suppliers->total() }} {{ \Illuminate\Support\Str::plural('supplier', $suppliers->total()) }}
                    @if ($search !== '')
                        matching &ldquo;{{ $search }}&rdquo;
                    @endif
                </p>
            </div>

            <form method="GET" action="{{ route('suppliers.index') }}" class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                <label for="supplier-search" class="sr-only">Search suppliers</label>
                <div class="relative flex-1 sm:w-64">
                    <input
                        id="supplier-search"
                        name="search"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Search name, company, email, phone..."
                        class="block w-full rounded-md border border-line-strong bg-surface py-1.5 pr-3 pl-8 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                    >
                    <svg class="pointer-events-none absolute top-1/2 left-2.5 h-4 w-4 -translate-y-1/2 text-ink-subtle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8" />
                        <path d="m21 21-4.3-4.3" />
                    </svg>
                </div>

                <div>
                    <label for="supplier-status-filter" class="sr-only">Filter by archive status</label>
                    <select
                        id="supplier-status-filter"
                        name="status"
                        class="block rounded-md border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                    >
                        <option value="all" @selected($selectedStatus === 'all')>All Statuses</option>
                        <option value="active" @selected($selectedStatus === 'active')>Active</option>
                        <option value="archived" @selected($selectedStatus === 'archived')>Archived</option>
                    </select>
                </div>

                <button
                    type="submit"
                    class="rounded-md border border-line bg-surface px-3 py-1.5 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                >
                    Filter
                </button>

                @if ($hasFilters)
                    <a
                        href="{{ route('suppliers.index') }}"
                        class="rounded-md border border-line bg-surface-subtle px-3 py-1.5 text-sm font-medium text-ink-muted transition-colors duration-150 hover:text-ink"
                    >
                        Clear
                    </a>
                @endif
            </form>
        </div>

        @if ($suppliers->isEmpty())
            @if ($hasFilters)
                <x-empty-state
                    heading="No matching suppliers"
                    description="No suppliers matched your search or status filter. Try another term or reset the filter."
                >
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                    </x-slot:icon>
                    <x-slot:actions>
                        <a
                            href="{{ route('suppliers.index') }}"
                            class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                        >
                            Clear Filters
                        </a>
                    </x-slot:actions>
                </x-empty-state>
            @else
                <x-empty-state
                    heading="No suppliers registered yet"
                    description="Add vendor records so catalog items can be linked to their sourcing partners."
                >
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2" />
                            <path d="M15 18H9" />
                            <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14" />
                            <circle cx="17" cy="18" r="2" />
                            <circle cx="7" cy="18" r="2" />
                        </svg>
                    </x-slot:icon>
                    <x-slot:actions>
                        <a
                            href="{{ route('suppliers.create') }}"
                            class="inline-flex items-center rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover"
                        >
                            Add Supplier
                        </a>
                    </x-slot:actions>
                </x-empty-state>
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-surface-subtle text-xs font-medium uppercase tracking-wider text-ink-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3">Supplier</th>
                            <th scope="col" class="px-5 py-3">Company</th>
                            <th scope="col" class="px-5 py-3">Email</th>
                            <th scope="col" class="px-5 py-3">Phone</th>
                            <th scope="col" class="px-5 py-3 text-right">Products</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($suppliers as $supplier)
                            <tr class="transition-colors duration-150 hover:bg-surface-subtle/70 {{ $supplier->trashed() ? 'bg-surface-subtle/40' : '' }}">
                                <td class="px-5 py-3.5 font-medium text-ink">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <a href="{{ route('suppliers.show', $supplier) }}" class="hover:text-accent hover:underline">
                                            {{ $supplier->name }}
                                        </a>
                                        @if ($supplier->trashed())
                                            <x-archived-badge />
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-ink-muted">
                                    {{ $supplier->company_name ?: '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-ink-muted">
                                    @if ($supplier->email)
                                        <span class="font-mono text-xs text-ink">{{ $supplier->email }}</span>
                                    @else
                                        <span class="text-ink-subtle">&mdash;</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-ink-muted">
                                    {{ $supplier->phone ?: '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono text-xs text-ink">
                                    {{ $supplier->products_count }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('suppliers.show', $supplier) }}"
                                            class="rounded-md border border-line bg-surface px-2.5 py-1 text-xs font-medium text-ink-muted transition-colors duration-150 hover:bg-surface-subtle hover:text-ink"
                                        >
                                            View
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
                                                    class="rounded-md border border-accent-border bg-accent-soft px-2.5 py-1 text-xs font-medium text-accent transition-colors duration-150 hover:bg-accent hover:text-white"
                                                >
                                                    Restore
                                                </button>
                                            </form>
                                        @else
                                            <a
                                                href="{{ route('suppliers.edit', $supplier) }}"
                                                class="rounded-md border border-line bg-surface px-2.5 py-1 text-xs font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                                            >
                                                Edit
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
                                                    class="rounded-md border border-warning-border bg-warning-soft px-2.5 py-1 text-xs font-medium text-warning transition-colors duration-150 hover:border-danger hover:bg-danger hover:text-white"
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

            @if ($suppliers->hasPages())
                <div class="border-t border-line bg-surface px-5 py-3.5">
                    {{ $suppliers->links() }}
                </div>
            @endif
        @endif
    </section>
@endsection
