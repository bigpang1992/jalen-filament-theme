<?php

namespace Jalen\FilamentTheme\Metrics;

use Jalen\FilamentTheme\ComponentCatalog;

/**
 * 径向条形卡片。组件编号：JL-CARD-RADIAL。
 *
 * @see ComponentCatalog::CARD_RADIAL
 */
class RadialBar extends MetricCard
{
    public string $componentId = ComponentCatalog::CARD_RADIAL;

    protected string $view = 'jalen-filament-theme::themes.jalen.metrics.split';

    protected function init(): void
    {
        parent::init();
        $this->useChart();
        $this->height(200);
        $this->chartHeight(160);
        $this->contentWidth(6, 6);
    }

    public function handle(): void
    {
        //
    }

    /**
     * @param  list<int|float>|int|float  $data
     */
    public function withChart(array|int|float $data): static
    {
        $series = is_array($data) ? array_values($data) : [$data];

        return $this->chart([
            'series' => $series,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultChartOptions(): array
    {
        return [
            'chart' => [
                'type' => 'radialBar',
                // 半圆径向条勿开 sparkline，ApexCharts 易渲染失败
                'sparkline' => ['enabled' => false],
            ],
            'plotOptions' => [
                'radialBar' => [
                    'startAngle' => -90,
                    'endAngle' => 90,
                    'hollow' => ['size' => '55%'],
                    'dataLabels' => [
                        'name' => ['show' => false],
                        'value' => [
                            'show' => true,
                            'fontSize' => '22px',
                            'fontWeight' => 600,
                            'offsetY' => -10,
                        ],
                    ],
                ],
            ],
            'stroke' => ['lineCap' => 'round'],
            'labels' => [' '],
            'tooltip' => ['enabled' => false],
        ];
    }
}
