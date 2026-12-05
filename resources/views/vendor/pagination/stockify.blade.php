@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-xs text-ink-muted">
            Showing
            <span class="font-medium text-ink">{{ $paginator->firstItem() }}</span>
            to
            <span class="font-medium text-ink">{{ $paginator->lastItem() }}</span>
            of
            <span class="font-medium text-ink">{{ $paginator->total() }}</span>
            results
        </p>

        <div class="inline-flex items-center gap-1">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <span
                    aria-disabled="true"
                    aria-label="Previous"
                    class="inline-flex items-center rounded-md border border-line bg-surface-subtle px-2.5 py-1.5 text-xs font-medium text-ink-subtle"
                >
                    Previous
                </span>
            @else
                <a
                    href="{{ $paginator->previousPageUrl() }}"
                    rel="prev"
                    class="inline-flex items-center rounded-md border border-line bg-surface px-2.5 py-1.5 text-xs font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                >
                    Previous
                </a>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 py-1 text-xs text-ink-subtle">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span
                                aria-current="page"
                                class="inline-flex min-w-8 items-center justify-center rounded-md border border-accent bg-accent px-2.5 py-1.5 text-xs font-medium text-white"
                            >
                                {{ $page }}
                            </span>
                        @else
                            <a
                                href="{{ $url }}"
                                class="inline-flex min-w-8 items-center justify-center rounded-md border border-line bg-surface px-2.5 py-1.5 text-xs font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                            >
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <a
                    href="{{ $paginator->nextPageUrl() }}"
                    rel="next"
                    class="inline-flex items-center rounded-md border border-line bg-surface px-2.5 py-1.5 text-xs font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                >
                    Next
                </a>
            @else
                <span
                    aria-disabled="true"
                    aria-label="Next"
                    class="inline-flex items-center rounded-md border border-line bg-surface-subtle px-2.5 py-1.5 text-xs font-medium text-ink-subtle"
                >
                    Next
                </span>
            @endif
        </div>
    </nav>
@endif
