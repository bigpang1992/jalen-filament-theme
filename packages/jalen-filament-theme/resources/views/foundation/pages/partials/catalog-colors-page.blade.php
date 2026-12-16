@php
    use Jalen\FilamentTheme\ComponentCatalog;
    use Jalen\FilamentTheme\RmbColors;

    $notes = RmbColors::notes();
    $idMap = [
        RmbColors::CNY_1 => ComponentCatalog::COLOR_RMB_1,
        RmbColors::CNY_5 => ComponentCatalog::COLOR_RMB_5,
        RmbColors::CNY_10 => ComponentCatalog::COLOR_RMB_10,
        RmbColors::CNY_20 => ComponentCatalog::COLOR_RMB_20,
        RmbColors::CNY_50 => ComponentCatalog::COLOR_RMB_50,
        RmbColors::CNY_100 => ComponentCatalog::COLOR_RMB_100,
    ];
@endphp

<section class="jalen-catalog-intro jalen-catalog-intro--category jalen-rmb-page__intro">
    <a class="jalen-catalog-back" href="{{ $this->indexUrl() }}">← 返回分类</a>
    <h2>系统配色 · 人民币色板</h2>
    <p>
        真源 <code>Jalen\FilamentTheme\RmbColors</code>。
        Soft+Compact 默认 <code>RmbColors::CNY_20</code>（棕色）。
        切换：<code>SoftCompactColors::filamentColors(RmbColors::CNY_100)</code>。
    </p>
</section>

<nav class="jalen-rmb-rail" aria-label="面额快速跳转">
    @foreach ($notes as $note)
        <a class="jalen-rmb-rail__item" href="#rmb-{{ $note['code'] }}" style="--rmb-primary: {{ $note['primary'] }}; --rmb-deep: {{ $note['primary_deep'] }}; --rmb-soft: {{ $note['primary_soft'] }};">
            <span class="jalen-rmb-rail__face">¥{{ $note['face'] }}</span>
            <span class="jalen-rmb-rail__tone">{{ $note['tone'] }}</span>
        </a>
    @endforeach
</nav>

<section class="jalen-rmb-page__section" aria-labelledby="rmb-overview-title">
    <div class="jalen-rmb-page__section-head">
        <div>
            <h3 id="rmb-overview-title" class="jalen-rmb-page__section-title">总览</h3>
            <p class="jalen-rmb-page__section-desc">六面额主色并排，便于对比冷暖与明度。</p>
        </div>
        <button
            type="button"
            class="jalen-rmb-page__id"
            title="点击复制编号"
            x-data
            x-on:click="window.jalenCatalogCopy(@js(ComponentCatalog::COLOR_RMB_OVERVIEW), '已复制编号')"
        >
            {{ ComponentCatalog::COLOR_RMB_OVERVIEW }}
        </button>
    </div>

    <div class="jalen-rmb-overview">
        @foreach ($notes as $note)
            <a class="jalen-rmb-overview__card" href="#rmb-{{ $note['code'] }}" style="--rmb-primary: {{ $note['primary'] }}; --rmb-deep: {{ $note['primary_deep'] }}; --rmb-soft: {{ $note['primary_soft'] }}; --rmb-accent: {{ $note['accent'] }}; --rmb-stage: {{ $note['stage'] }}; --rmb-paper: {{ $note['paper'] }};">
                <div class="jalen-rmb-overview__top">
                    <span class="jalen-rmb-overview__face">¥{{ $note['face'] }}</span>
                    <span class="jalen-rmb-overview__meta">
                        <strong>{{ $note['tone'] }}</strong>
                        <small>{{ $note['edition'] }} 版</small>
                    </span>
                </div>
                <div class="jalen-rmb-overview__bar" aria-hidden="true">
                    <i style="background: {{ $note['primary_deep'] }}"></i>
                    <i style="background: {{ $note['primary'] }}"></i>
                    <i style="background: {{ $note['primary_soft'] }}"></i>
                    <i style="background: {{ $note['accent'] }}"></i>
                </div>
                <code class="jalen-rmb-overview__hex">{{ $note['primary'] }}</code>
            </a>
        @endforeach
    </div>
</section>

<section class="jalen-rmb-page__section" aria-labelledby="rmb-detail-title">
    <div class="jalen-rmb-page__section-head">
        <div>
            <h3 id="rmb-detail-title" class="jalen-rmb-page__section-title">面额明细</h3>
            <p class="jalen-rmb-page__section-desc">完整色阶与控件示意；点击编号可复制。</p>
        </div>
    </div>

    <div class="jalen-rmb-details">
        @foreach ($notes as $code => $note)
            @php $jlId = $idMap[$code] ?? $code; @endphp
            <article class="jalen-rmb-detail" id="rmb-{{ $note['code'] }}" style="--rmb-primary: {{ $note['primary'] }}; --rmb-deep: {{ $note['primary_deep'] }}; --rmb-soft: {{ $note['primary_soft'] }}; --rmb-accent: {{ $note['accent'] }}; --rmb-stage: {{ $note['stage'] }}; --rmb-paper: {{ $note['paper'] }};">
                <header class="jalen-rmb-detail__head">
                    <div class="jalen-rmb-detail__brand">
                        <div class="jalen-rmb-detail__face" aria-hidden="true">¥{{ $note['face'] }}</div>
                        <div class="jalen-rmb-detail__titles">
                            <h4 class="jalen-rmb-detail__title">{{ $note['label'] }} · {{ $note['tone'] }}</h4>
                            <p class="jalen-rmb-detail__motif">{{ $note['motif'] }} · {{ $note['edition'] }} 版 · <code>{{ $note['code'] }}</code></p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="jalen-rmb-page__id"
                        title="点击复制编号"
                        x-data
                        x-on:click="window.jalenCatalogCopy(@js($jlId), '已复制编号')"
                    >
                        {{ $jlId }}
                    </button>
                </header>

                <div class="jalen-rmb-detail__swatches" role="list">
                    <div class="jalen-rmb-detail__swatch" role="listitem" style="background: {{ $note['primary'] }}">
                        <span>主色</span>
                        <code>{{ $note['primary'] }}</code>
                    </div>
                    <div class="jalen-rmb-detail__swatch" role="listitem" style="background: {{ $note['primary_deep'] }}">
                        <span>深色</span>
                        <code>{{ $note['primary_deep'] }}</code>
                    </div>
                    <div class="jalen-rmb-detail__swatch jalen-rmb-detail__swatch--light" role="listitem" style="background: {{ $note['primary_soft'] }}">
                        <span>浅色</span>
                        <code>{{ $note['primary_soft'] }}</code>
                    </div>
                    <div class="jalen-rmb-detail__swatch jalen-rmb-detail__swatch--light" role="listitem" style="background: {{ $note['accent'] }}">
                        <span>辅色</span>
                        <code>{{ $note['accent'] }}</code>
                    </div>
                    <div class="jalen-rmb-detail__swatch jalen-rmb-detail__swatch--light" role="listitem" style="background: {{ $note['paper'] }}">
                        <span>纸色</span>
                        <code>{{ $note['paper'] }}</code>
                    </div>
                    <div class="jalen-rmb-detail__swatch" role="listitem" style="background: {{ $note['stage'] }}">
                        <span>舞台</span>
                        <code>{{ $note['stage'] }}</code>
                    </div>
                </div>

                <div class="jalen-rmb-detail__scale" aria-label="Filament primary 色阶">
                    @foreach ([50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950] as $step)
                        @php $hex = $note['scale'][$step] ?? '#ccc'; @endphp
                        <div class="jalen-rmb-detail__step{{ $step <= 300 ? ' is-light' : '' }}" title="{{ $step }} · {{ $hex }}" style="background: {{ $hex }}">
                            <span>{{ $step }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="jalen-rmb-detail__preview">
                    <button type="button" class="jalen-rmb-detail__btn" tabindex="-1">主按钮</button>
                    <button type="button" class="jalen-rmb-detail__btn jalen-rmb-detail__btn--soft" tabindex="-1">浅色按钮</button>
                    <span class="jalen-rmb-detail__chip">状态徽章</span>
                    <span class="jalen-rmb-detail__hint">Panel::colors() ← scale[50…950]</span>
                </div>
            </article>
        @endforeach
    </div>
</section>
