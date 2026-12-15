<?php

namespace Jalen\FilamentTheme\Metrics;

use Jalen\FilamentTheme\ComponentCatalog;

/**
 * 基础统计卡片（无图表）。组件编号：JL-CARD-BASIC。
 *
 * @see ComponentCatalog::CARD_BASIC
 */
class Card extends MetricCard
{
    public string $componentId = ComponentCatalog::CARD_BASIC;

    public function handle(): void
    {
        // 子类或 Livewire 调用方覆盖；默认空内容供组件库静态演示。
    }

    /**
     * 涨幅脚注。
     */
    public function up(int|float|string $percent, string $label = '上升'): static
    {
        return $this->footer(
            '<span class="jalen-metric-trend is-up">↑ '.$percent.'% '.$label.'</span>'
        );
    }

    /**
     * 跌幅脚注。
     */
    public function down(int|float|string $percent, string $label = '下降'): static
    {
        return $this->footer(
            '<span class="jalen-metric-trend is-down">↓ '.$percent.'% '.$label.'</span>'
        );
    }

    /**
     * 大号主数值布局。
     */
    public function withContent(string|int|float $value): static
    {
        $safe = e((string) $value);

        return $this->content(
            <<<HTML
<div class="jalen-metric-value-row">
    <div class="jalen-metric-value">{$safe}</div>
</div>
HTML
        );
    }
}
