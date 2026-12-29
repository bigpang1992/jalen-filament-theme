<x-filament-panels::page>
    @php
        $stats = $this->stats();
        $viewed = $this->topViewed();
        $maxViews = max(1, (int) ($viewed->max('view_count') ?? 0));
    @endphp

    <div class="jf-fin">
        <div class="jf-fin-grid">
            <article class="jf-fin-kpi">
                <div class="jf-fin-kpi__top">
                    <p class="jf-fin-kpi__label">{{ __('admin.fields.paid_amount') }}</p>
                    <span class="jf-fin-kpi__icon jf-fin-kpi__icon--ok" aria-hidden="true">
                        <x-filament::icon icon="heroicon-o-check-circle" class="h-5 w-5" />
                    </span>
                </div>
                <p class="jf-fin-kpi__value">¥{{ number_format((float) $stats['paid'], 2) }}</p>
                <p class="jf-fin-kpi__hint">{{ number_format((float) $stats['paid_pct'], 1) }}% 资金占比</p>
            </article>

            <article class="jf-fin-kpi">
                <div class="jf-fin-kpi__top">
                    <p class="jf-fin-kpi__label">{{ __('admin.fields.cod_amount') }}</p>
                    <span class="jf-fin-kpi__icon jf-fin-kpi__icon--warn" aria-hidden="true">
                        <x-filament::icon icon="heroicon-o-clock" class="h-5 w-5" />
                    </span>
                </div>
                <p class="jf-fin-kpi__value">¥{{ number_format((float) $stats['cod'], 2) }}</p>
                <p class="jf-fin-kpi__hint">{{ number_format((float) $stats['cod_pct'], 1) }}% 资金占比</p>
            </article>

            <article class="jf-fin-kpi">
                <div class="jf-fin-kpi__top">
                    <p class="jf-fin-kpi__label">{{ __('admin.fields.refund_amount') }}</p>
                    <span class="jf-fin-kpi__icon jf-fin-kpi__icon--err" aria-hidden="true">
                        <x-filament::icon icon="heroicon-o-arrow-uturn-left" class="h-5 w-5" />
                    </span>
                </div>
                <p class="jf-fin-kpi__value">¥{{ number_format((float) $stats['refund'], 2) }}</p>
                <p class="jf-fin-kpi__hint">退款率 {{ number_format((float) $stats['refund_rate'], 1) }}%</p>
            </article>

            <article class="jf-fin-kpi">
                <div class="jf-fin-kpi__top">
                    <p class="jf-fin-kpi__label">{{ __('admin.nav.orders') }}</p>
                    <span class="jf-fin-kpi__icon jf-fin-kpi__icon--brand" aria-hidden="true">
                        <x-filament::icon icon="heroicon-o-shopping-bag" class="h-5 w-5" />
                    </span>
                </div>
                <p class="jf-fin-kpi__value">{{ number_format((int) $stats['orders']) }}</p>
                <p class="jf-fin-kpi__hint">客单均价 ¥{{ number_format((float) $stats['avg_order'], 2) }}</p>
            </article>
        </div>

        <section class="jf-fin-card">
            <header class="jf-fin-card__head">
                <h2 class="jf-fin-card__title">资金构成与净收入</h2>
                <p class="jf-fin-card__sub">按当前订单与售后记录实时汇总</p>
            </header>
            <div class="jf-fin-card__body">
                <div class="jf-fin-metrics">
                    <div class="jf-fin-metric">
                        <span class="jf-fin-metric__label">净收入（已支付 − 售后）</span>
                        <strong class="jf-fin-metric__value">¥{{ number_format((float) $stats['net'], 2) }}</strong>
                    </div>
                    <div class="jf-fin-metric">
                        <span class="jf-fin-metric__label">平均订单金额</span>
                        <strong class="jf-fin-metric__value">¥{{ number_format((float) $stats['avg_order'], 2) }}</strong>
                    </div>
                    <div class="jf-fin-metric">
                        <span class="jf-fin-metric__label">售后退款率</span>
                        <strong class="jf-fin-metric__value">{{ number_format((float) $stats['refund_rate'], 1) }}%</strong>
                    </div>
                </div>

                <div class="jf-fin-bar" role="img" aria-label="资金构成比例">
                    <span class="jf-fin-bar__seg jf-fin-bar__seg--paid" style="width: {{ number_format((float) $stats['paid_pct'], 2, '.', '') }}%"></span>
                    <span class="jf-fin-bar__seg jf-fin-bar__seg--cod" style="width: {{ number_format((float) $stats['cod_pct'], 2, '.', '') }}%"></span>
                    <span class="jf-fin-bar__seg jf-fin-bar__seg--refund" style="width: {{ number_format((float) $stats['refund_pct'], 2, '.', '') }}%"></span>
                </div>

                <div class="jf-fin-legend">
                    <span class="jf-fin-legend__item">
                        <span class="jf-fin-dot jf-fin-dot--paid" aria-hidden="true"></span>
                        {{ __('admin.fields.paid_amount') }}：¥{{ number_format((float) $stats['paid'], 2) }}
                    </span>
                    <span class="jf-fin-legend__item">
                        <span class="jf-fin-dot jf-fin-dot--cod" aria-hidden="true"></span>
                        {{ __('admin.fields.cod_amount') }}：¥{{ number_format((float) $stats['cod'], 2) }}
                    </span>
                    <span class="jf-fin-legend__item">
                        <span class="jf-fin-dot jf-fin-dot--refund" aria-hidden="true"></span>
                        {{ __('admin.fields.refund_amount') }}：¥{{ number_format((float) $stats['refund'], 2) }}
                    </span>
                </div>
            </div>
        </section>

        <section class="jf-fin-card">
            <header class="jf-fin-card__head">
                <h2 class="jf-fin-card__title">{{ __('admin.fields.view_rank') }}</h2>
                <p class="jf-fin-card__sub">Top {{ $viewed->count() }} 热门商品</p>
            </header>
            @if ($viewed->isNotEmpty())
                <div class="jf-fin-table-wrap">
                    <table class="jf-fin-table">
                        <thead>
                            <tr>
                                <th style="width: 64px">排名</th>
                                <th>商品名称</th>
                                <th class="jf-fin-num">浏览量</th>
                                <th class="jf-fin-num">销量</th>
                                <th class="jf-fin-num">转化率</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($viewed as $index => $product)
                                @php
                                    $rank = $index + 1;
                                    $views = (int) $product->view_count;
                                    $sales = (int) $product->sales_count;
                                    $pct = min(100, ($views / $maxViews) * 100);
                                    $conv = $views > 0 ? min(100, ($sales / $views) * 100) : 0;
                                @endphp
                                <tr>
                                    <td>
                                        <span class="jf-fin-rank {{ $rank <= 3 ? 'jf-fin-rank--'.$rank : '' }}">{{ $rank }}</span>
                                    </td>
                                    <td>{{ $product->name }}</td>
                                    <td class="jf-fin-num">
                                        <div class="jf-fin-meter">
                                            <span class="jf-fin-meter__track" aria-hidden="true">
                                                <span class="jf-fin-meter__fill" style="width: {{ number_format($pct, 1, '.', '') }}%"></span>
                                            </span>
                                            <span>{{ number_format($views) }}</span>
                                        </div>
                                    </td>
                                    <td class="jf-fin-num">{{ number_format($sales) }}</td>
                                    <td class="jf-fin-num">{{ number_format($conv, 1) }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="jf-fin-empty">暂无商品浏览数据</p>
            @endif
        </section>
    </div>
</x-filament-panels::page>
