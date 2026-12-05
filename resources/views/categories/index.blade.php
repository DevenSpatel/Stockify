@extends('layouts.app')

@section('title', 'Categories')
@section('breadcrumb', 'Categories')

@section('content')
    <x-page-header
        title="Categories"
        description="Organize catalog items into consistent product groupings."
    >
        <x-slot:actions>
            <a
                href="{{ route('categories.create') }}"
                class="inline-flex items-center gap-1.5 rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-1"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14" />
                    <path d="M12 5v14" />
                </svg>
                <span>Add Category</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <section aria-labelledby="categories-directory-heading" class="overflow-hidden rounded-lg border border-line bg-surface">
        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 id="categories-directory-heading" class="text-sm font-semibold text-ink">Category Directory</h2>
                <p class="text-xs text-ink-muted">
                    {{ $categories->total() }} {{ \Illuminate\Support\Str::plural('category', $categories->total()) }}
                    @if ($search !== '')
                        matching &ldquo;{{ $search }}&rdquo;
                    @endif
                </p>
            </div>

            <form method="GET" action="{{ route('categories.index') }}" class="flex w-full items-center gap-2 sm:w-auto">
                <label for="category-search" class="sr-only">Search categories by name</label>
                <div class="relative flex-1 sm:w-64">
                    <input
                        id="category-search"
                        name="search"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Search categories by name..."
                        class="block w-full rounded-md border border-line-strong bg-surface py-1.5 pr-3 pl-8 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                    >
                    <svg class="pointer-events-none absolute top-1/2 left-2.5 h-4 w-4 -translate-y-1/2 text-ink-subtle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8" />
                        <path d="m21 21-4.3-4.3" />
                    </svg>
                </div>

                <button
                    type="submit"
                    class="rounded-md border border-line bg-surface px-3 py-1.5 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                >
                    Search
                </button>

                @if ($search !== '')
                    <a
                        href="{{ route('categories.index') }}"
                        class="rounded-md border border-line bg-surface-subtle px-3 py-1.5 text-sm font-medium text-ink-muted transition-colors duration-150 hover:text-ink"
                    >
                        Clear
                    </a>
                @endif
            </form>
        </div>

        @if ($categories->isEmpty())
            @if ($search !== '')
                <x-empty-state
                    heading="No matching categories"
                    description="No categories matched your search query. Try a different name or clear the search filter."
                >
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                    </x-slot:icon>
                    <x-slot:actions>
                        <a
                            href="{{ route('categories.index') }}"
                            class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                        >
                            Clear Search
                        </a>
                    </x-slot:actions>
                </x-empty-state>
            @else
                <x-empty-state
                    heading="No categories created yet"
                    description="Create product categories to structure your catalog before registering SKUs."
                >
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 20h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.93a2 2 0 0 1-1.66-.9l-.82-1.2A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13c0 1.1.9 2 2 2Z" />
                        </svg>
                    </x-slot:icon>
                    <x-slot:actions>
                        <a
                            href="{{ route('categories.create') }}"
                            class="inline-flex items-center rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover"
                        >
                            Add Category
                        </a>
                    </x-slot:actions>
                </x-empty-state>
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-surface-subtle text-xs font-medium uppercase tracking-wider text-ink-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3">Name</th>
                            <th scope="col" class="px-5 py-3">Slug</th>
                            <th scope="col" class="px-5 py-3">Description</th>
                            <th scope="col" class="px-5 py-3 text-right">Products</th>
                            <th scope="col" class="px-5 py-3">Updated</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($categories as $category)
                            <tr class="transition-colors duration-150 hover:bg-surface-subtle/70">
                                <td class="px-5 py-3.5 font-medium text-ink">
                                    <a href="{{ route('categories.show', $category) }}" class="hover:text-accent hover:underline">
                                        {{ $category->name }}
                                    </a>
                                </td>
                                <td class="px-5 py-3.5 font-mono text-xs text-ink-muted">
                                    {{ $category->slug }}
                                </td>
                                <td class="max-w-xs px-5 py-3.5 text-ink-muted">
                                    @if ($category->description)
                                        <span class="line-clamp-2">{{ $category->description }}</span>
                                    @else
                                        <span class="text-ink-subtle">&mdash;</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono text-xs text-ink">
                                    {{ $category->products_count }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-xs text-ink-muted">
                                    {{ $category->updated_at->format('M j, Y') }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('categories.show', $category) }}"
                                            class="rounded-md border border-line bg-surface px-2.5 py-1 text-xs font-medium text-ink-muted transition-colors duration-150 hover:bg-surface-subtle hover:text-ink"
                                        >
                                            View
                                        </a>
                                        <a
                                            href="{{ route('categories.edit', $category) }}"
                                            class="rounded-md border border-line bg-surface px-2.5 py-1 text-xs font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                                        >
                                            Edit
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
                                                class="rounded-md border border-danger-border bg-danger-soft px-2.5 py-1 text-xs font-medium text-danger transition-colors duration-150 hover:bg-danger hover:text-white"
                                            >
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($categories->hasPages())
                <div class="border-t border-line bg-surface px-5 py-3.5">
                    {{ $categories->links() }}
                </div>
            @endif
        @endif
    </section>
@endsection
