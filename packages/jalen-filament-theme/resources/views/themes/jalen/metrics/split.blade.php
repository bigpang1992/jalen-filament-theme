@php
    /** @var \App\Filament\Themes\Jalen\Metrics\MetricCard $card */
    $minHeight = max(120, (int) $card->height);
    $chartKey = md5(json_encode($card->resolvedChartOptions()));
    [$contentCols, $chartCols] = $card->contentWidth;
@endphp

<div
    class="jalen-metric-card jalen-metric-card--split"
    data-jalen-component="{{ $card->componentId }}"
    style="--jalen-metric-min-h: {{ $minHeight }}px; --jalen-metric-content-cols: {{ $contentCols }}; --jalen-metric-chart-cols: {{ $chartCols }};"
    wire:key="jalen-metric-{{ $card->getId() }}-{{ $card->option }}-{{ $chartKey }}"
>
    <header class="jalen-metric-head">
        <div class="jalen-metric-head-main">
            @if (filled($card->title))
                <h3 class="jalen-metric-title">{{ $card->title }}</h3>
            @endif
        </div>
        <div class="jalen-metric-head-side">
            @if ($card->dropdown !== [])
                <label class="jalen-metric-dropdown">
                    <select wire:change="selectOption($event.target.value)" class="jalen-metric-select" aria-label="统计区间">
                        @foreach ($card->dropdown as $value => $label)
                            <option value="{{ $value }}" @selected($card->option === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            @elseif (filled($card->subTitle))
                <span class="jalen-metric-subtitle">{{ $card->subTitle }}</span>
            @endif
        </div>
    </header>

    <div class="jalen-metric-split">
        <div class="jalen-metric-split-content">
            {!! $card->content !!}
            @if ($card->footer)
                <div class="jalen-metric-foot">{!! $card->footer !!}</div>
            @endif
        </div>

        @if ($card->useChart)
            <div
                class="jalen-metric-split-chart"
                style="height: {{ $card->chartHeight }}px;"
                wire:ignore
                data-jalen-chart='@json($card->resolvedChartOptions())'
                x-data="jalenApexChart(JSON.parse($el.dataset.jalenChart || '{}'))"
                x-init="$nextTick(() => initChart($refs.chart))"
            >
                <div x-ref="chart" class="jalen-metric-chart-el"></div>
            </div>
        @endif
    </div>
</div>
