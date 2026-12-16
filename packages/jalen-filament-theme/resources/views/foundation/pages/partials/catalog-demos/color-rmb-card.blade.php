@php
    /** @var array $note */
    $compact = (bool) ($compact ?? false);
    $scale = $note['scale'] ?? [];
    $steps = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];
@endphp

<article class="jalen-rmb-card{{ $compact ? ' jalen-rmb-card--compact' : '' }}" style="--rmb-primary: {{ $note['primary'] }}; --rmb-deep: {{ $note['primary_deep'] }}; --rmb-soft: {{ $note['primary_soft'] }}; --rmb-accent: {{ $note['accent'] }}; --rmb-stage: {{ $note['stage'] }}; --rmb-paper: {{ $note['paper'] }};">
    <header class="jalen-rmb-card__head">
        <div class="jalen-rmb-card__face" aria-hidden="true">¥{{ $note['face'] }}</div>
        <div class="jalen-rmb-card__titles">
            <h3 class="jalen-rmb-card__label">{{ $note['label'] }} · {{ $note['tone'] }}</h3>
            <p class="jalen-rmb-card__motif">{{ $note['motif'] }} · {{ $note['edition'] }} 版</p>
        </div>
        <code class="jalen-rmb-card__code">{{ $note['code'] }}</code>
    </header>

    <div class="jalen-rmb-card__swatches" role="list">
        <div class="jalen-rmb-card__swatch" role="listitem" style="background: {{ $note['primary'] }}">
            <span>主色</span>
            <code>{{ $note['primary'] }}</code>
        </div>
        <div class="jalen-rmb-card__swatch" role="listitem" style="background: {{ $note['primary_deep'] }}">
            <span>深色</span>
            <code>{{ $note['primary_deep'] }}</code>
        </div>
        <div class="jalen-rmb-card__swatch jalen-rmb-card__swatch--light" role="listitem" style="background: {{ $note['primary_soft'] }}">
            <span>浅色</span>
            <code>{{ $note['primary_soft'] }}</code>
        </div>
        <div class="jalen-rmb-card__swatch jalen-rmb-card__swatch--light" role="listitem" style="background: {{ $note['accent'] }}">
            <span>辅色</span>
            <code>{{ $note['accent'] }}</code>
        </div>
    </div>

    @unless ($compact)
        <div class="jalen-rmb-card__scale" aria-label="Filament primary 色阶">
            @foreach ($steps as $step)
                @php $hex = $scale[$step] ?? '#ccc'; @endphp
                <div class="jalen-rmb-card__step" title="{{ $step }} · {{ $hex }}" style="background: {{ $hex }}">
                    <span>{{ $step }}</span>
                </div>
            @endforeach
        </div>
        <div class="jalen-rmb-card__preview">
            <button type="button" class="jalen-rmb-card__btn" tabindex="-1">主按钮</button>
            <button type="button" class="jalen-rmb-card__btn jalen-rmb-card__btn--soft" tabindex="-1">浅色按钮</button>
            <span class="jalen-rmb-card__chip">状态徽章</span>
        </div>
    @endunless
</article>
