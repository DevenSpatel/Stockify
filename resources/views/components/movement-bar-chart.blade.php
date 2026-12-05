@props([
    'series',
    'title',
    'emptyHeading' => 'No stock movement data',
    'emptyDescription' => 'No stock transactions were recorded during this period.',
    'height' => 210,
])

@php
    $count = count($series);
    $maxValue = 0;

    foreach ($series as $point) {
        $maxValue = max($maxValue, (int) $point['stock_in'], (int) $point['stock_out']);
    }

    $hasData = $count > 0 && $maxValue > 0;
    $yMax = $maxValue > 0 ? (int) ceil($maxValue / 4) * 4 : 4;

    if ($yMax < 4) {
        $yMax = 4;
    }

    $svgWidth = 760;
    $svgHeight = (int) $height;
    $padLeft = 46;
    $padRight = 16;
    $padTop = 16;
    $padBottom = 34;
    $plotWidth = $svgWidth - $padLeft - $padRight;
    $plotHeight = $svgHeight - $padTop - $padBottom;

    $slotWidth = $count > 0 ? $plotWidth / $count : $plotWidth;
    $barWidth = max(4, min(18, ($slotWidth * 0.68) / 2));
    $barGap = max(1, min(4, $barWidth * 0.25));

    $labelStep = match (true) {
        $count <= 10 => 1,
        $count <= 21 => 2,
        $count <= 45 => 5,
        $count <= 95 => 10,
        default => max(1, (int) ceil($count / 8)),
    };
@endphp

@if (! $hasData)
    <x-empty-state :heading="$emptyHeading" :description="$emptyDescription" />
@else
    <div class="relative" data-chart-container>
        <div
            data-chart-tooltip
            class="pointer-events-none absolute top-2 right-2 z-10 hidden rounded-md border border-line bg-surface px-3 py-2 text-xs shadow-sm"
            role="status"
            aria-live="polite"
        >
            <p class="font-medium text-ink" data-tooltip-label></p>
            <div class="mt-1 flex items-center gap-3 font-mono text-[11px]">
                <span class="text-accent">In: <strong data-tooltip-in>0</strong></span>
                <span class="text-danger">Out: <strong data-tooltip-out>0</strong></span>
            </div>
        </div>

        <svg
            viewBox="0 0 {{ $svgWidth }} {{ $svgHeight }}"
            class="h-auto w-full overflow-visible"
            role="img"
            aria-label="{{ $title }}"
        >
            {{-- Horizontal grid lines and Y-axis ticks --}}
            @for ($step = 0; $step <= 4; $step++)
                @php
                    $tickValue = (int) round(($yMax / 4) * $step);
                    $yPos = $padTop + $plotHeight - ($plotHeight * ($step / 4));
                @endphp
                <line
                    x1="{{ $padLeft }}"
                    y1="{{ number_format($yPos, 2, '.', '') }}"
                    x2="{{ $svgWidth - $padRight }}"
                    y2="{{ number_format($yPos, 2, '.', '') }}"
                    stroke="{{ $step === 0 ? '#ccccbf' : '#e2e2dc' }}"
                    stroke-width="1"
                />
                <text
                    x="{{ $padLeft - 8 }}"
                    y="{{ number_format($yPos + 3.5, 2, '.', '') }}"
                    text-anchor="end"
                    fill="#707773"
                    font-size="10"
                    font-family="ui-monospace, SFMono-Regular, Menlo, monospace"
                >
                    {{ number_format($tickValue) }}
                </text>
            @endfor

            {{-- Grouped Stock In / Stock Out bars --}}
            @foreach ($series as $index => $point)
                @php
                    $inQty = (int) $point['stock_in'];
                    $outQty = (int) $point['stock_out'];
                    $slotCenter = $padLeft + ($index + 0.5) * $slotWidth;
                    $groupWidth = ($barWidth * 2) + $barGap;
                    $inX = $slotCenter - ($groupWidth / 2);
                    $outX = $inX + $barWidth + $barGap;

                    $inHeight = $inQty > 0 ? max(2, ($inQty / $yMax) * $plotHeight) : 0;
                    $outHeight = $outQty > 0 ? max(2, ($outQty / $yMax) * $plotHeight) : 0;
                    $inY = $padTop + $plotHeight - $inHeight;
                    $outY = $padTop + $plotHeight - $outHeight;
                    $showTick = ($index % $labelStep === 0) || ($index === $count - 1 && ($count - 1) % $labelStep >= max(1, (int) floor($labelStep / 2)));
                @endphp

                <g
                    tabindex="0"
                    data-chart-group
                    data-label="{{ $point['label'] }}"
                    data-in="{{ number_format($inQty) }}"
                    data-out="{{ number_format($outQty) }}"
                    class="cursor-pointer focus:outline-none"
                >
                    <title>{{ $point['label'] }} — Stock In: {{ number_format($inQty) }}, Stock Out: {{ number_format($outQty) }}</title>

                    <rect
                        x="{{ number_format($padLeft + ($index * $slotWidth), 2, '.', '') }}"
                        y="{{ $padTop }}"
                        width="{{ number_format($slotWidth, 2, '.', '') }}"
                        height="{{ $plotHeight }}"
                        fill="transparent"
                    />

                    @if ($inHeight > 0)
                        <rect
                            x="{{ number_format($inX, 2, '.', '') }}"
                            y="{{ number_format($inY, 2, '.', '') }}"
                            width="{{ number_format($barWidth, 2, '.', '') }}"
                            height="{{ number_format($inHeight, 2, '.', '') }}"
                            rx="1.5"
                            fill="#185c4b"
                        />
                    @endif

                    @if ($outHeight > 0)
                        <rect
                            x="{{ number_format($outX, 2, '.', '') }}"
                            y="{{ number_format($outY, 2, '.', '') }}"
                            width="{{ number_format($barWidth, 2, '.', '') }}"
                            height="{{ number_format($outHeight, 2, '.', '') }}"
                            rx="1.5"
                            fill="#b42318"
                        />
                    @endif
                </g>

                @if ($showTick)
                    <text
                        x="{{ number_format($slotCenter, 2, '.', '') }}"
                        y="{{ $svgHeight - 10 }}"
                        text-anchor="middle"
                        fill="#707773"
                        font-size="10"
                    >
                        {{ $point['label'] }}
                    </text>
                @endif
            @endforeach
        </svg>
    </div>
@endif
