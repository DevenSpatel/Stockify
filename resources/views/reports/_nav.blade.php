@php
    $reportTabs = [
        ['route' => 'reports.index', 'label' => 'Reports Hub'],
        ['route' => 'reports.inventory', 'label' => 'Inventory'],
        ['route' => 'reports.stock-in', 'label' => 'Stock In'],
        ['route' => 'reports.stock-out', 'label' => 'Stock Out'],
        ['route' => 'reports.stock-movement', 'label' => 'Stock Movement'],
        ['route' => 'reports.low-stock', 'label' => 'Low Stock'],
        ['route' => 'reports.valuation', 'label' => 'Valuation'],
    ];
@endphp

<nav aria-label="Reports navigation" class="overflow-x-auto border-b border-line bg-surface">
    <div class="flex min-w-max items-center gap-1 px-4">
        @foreach ($reportTabs as $tab)
            @php
                $isActive = request()->routeIs($tab['route']);
            @endphp
            <a
                href="{{ route($tab['route']) }}"
                @if ($isActive) aria-current="page" @endif
                class="border-b-2 px-3.5 py-3 text-xs font-medium whitespace-nowrap transition-colors duration-150 {{ $isActive ? 'border-accent text-accent' : 'border-transparent text-ink-muted hover:border-line-strong hover:text-ink' }}"
            >
                {{ $tab['label'] }}
            </a>
        @endforeach
    </div>
</nav>
