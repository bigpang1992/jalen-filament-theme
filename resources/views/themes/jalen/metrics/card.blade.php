@php
    /** @var \App\Filament\Themes\Jalen\Metrics\MetricCard $card */
    $minHeight = max(120, (int) $card->height);
@endphp

<div
    class="jalen-metric-card"
    data-jalen-component="{{ $card->componentId }}"
    style="--jalen-metric-min-h: {{ $minHeight }}px"
    wire:key="jalen-metric-{{ $card->getId() }}-{{ $card->option }}"
>
    <header class="jalen-metric-head">
        <div class="jalen-metric-head-main">
            @if (filled($card->title))
                <h3 class="jalen-metric-title">{{ $card->title }}</h3>
            @endif
            @if ($card->header)
                <div class="jalen-metric-header-extra">{!! $card->header !!}</div>
            @endif
        </div>

        <div class="jalen-metric-head-side">
            @if ($card->dropdown !== [])
                <label class="jalen-metric-dropdown">
                    <select
                        wire:change="selectOption($event.target.value)"
                        class="jalen-metric-select"
                        aria-label="统计区间"
                    >
                        @foreach ($card->dropdown as $value => $label)
                            <option value="{{ $value }}" @selected($card->option === (string) $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </label>
            @elseif (filled($card->subTitle))
                <span class="jalen-metric-subtitle">{{ $card->subTitle }}</span>
            @endif
        </div>
    </header>

    <div class="jalen-metric-body">
        {!! $card->content !!}
    </div>

    @if ($card->footer)
        <footer class="jalen-metric-foot">
            {!! $card->footer !!}
        </footer>
    @endif
</div>
