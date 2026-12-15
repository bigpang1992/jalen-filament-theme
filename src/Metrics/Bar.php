<?php

namespace Jalen\FilamentTheme\Metrics;

use Jalen\FilamentTheme\ComponentCatalog;

/**
 * 柱状图卡片。组件编号：JL-CARD-BAR。
 *
 * @see ComponentCatalog::CARD_BAR
 */
class Bar extends MetricCard
{
    public string $componentId = ComponentCatalog::CARD_BAR;

    protected string $view = 'jalen-filament-theme::themes.jalen.metrics.split';

    protected function init(): void
    {
        parent::init();
        $this->useChart();
        $this->height(183);
        $this->chartHeight(140);
        $this->contentWidth(5, 7);
    }

    public function handle(): void
    {
        //
    }

    /**
     * @param  list<array{name?: string, data: list<int|float>}>  $series
     */
    public function withChart(array $series): static
    {
        return $this->chart([
            'series' => array_values($series),
        ]);
    }

    public function withContent(string $title, string $delta, string $style = 'success'): static
    {
        $safeTitle = e($title);
        $safeDelta = e($delta);
        $safeStyle = e($style);
        $range = e($this->dropdown[$this->option] ?? '所选区间');

        return $this->content(
            <<<HTML
<div class="jalen-metric-split-copy">
    <div class="jalen-metric-value">{$safeTitle}</div>
    <div class="jalen-metric-delta is-{$safeStyle}">
        <strong>{$safeDelta}</strong>
        <span>对比 {$range}</span>
    </div>
</div>
HTML
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultChartOptions(): array
    {
        return [
            'chart' => [
                'type' => 'bar',
                'sparkline' => ['enabled' => false],
            ],
            'plotOptions' => [
                'bar' => [
                    'columnWidth' => '45%',
                    'distributed' => true,
                    'borderRadius' => 4,
                ],
            ],
            'dataLabels' => ['enabled' => false],
            'xaxis' => [
                'labels' => ['show' => false],
                'axisBorder' => ['show' => false],
                'axisTicks' => ['show' => false],
            ],
            'yaxis' => ['show' => false],
            'grid' => ['show' => false],
            'legend' => ['show' => false],
            'tooltip' => ['enabled' => true],
        ];
    }
}
