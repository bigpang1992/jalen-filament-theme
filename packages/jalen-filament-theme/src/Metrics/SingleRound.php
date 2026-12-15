<?php

namespace Jalen\FilamentTheme\Metrics;

use Jalen\FilamentTheme\ComponentCatalog;

/**
 * 单圆环卡片。组件编号：JL-CARD-SINGLE-ROUND。
 *
 * @see ComponentCatalog::CARD_SINGLE_ROUND
 */
class SingleRound extends MetricCard
{
    public string $componentId = ComponentCatalog::CARD_SINGLE_ROUND;

    protected string $view = 'jalen-filament-theme::themes.jalen.metrics.single-round';

    protected function init(): void
    {
        parent::init();
        $this->useChart();
        $this->height(200);
        $this->chartHeight(160);
    }

    public function handle(): void
    {
        //
    }

    public function withChart(int|float $percent): static
    {
        return $this->chart([
            'series' => [$percent],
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
                'sparkline' => ['enabled' => false],
            ],
            'plotOptions' => [
                'radialBar' => [
                    'hollow' => ['size' => '65%'],
                    'dataLabels' => [
                        'name' => [
                            'show' => true,
                            'fontSize' => '12px',
                            'offsetY' => 18,
                        ],
                        'value' => [
                            'show' => true,
                            'fontSize' => '24px',
                            'fontWeight' => 600,
                            'offsetY' => -8,
                        ],
                    ],
                ],
            ],
            'stroke' => ['lineCap' => 'round'],
            'tooltip' => ['enabled' => false],
        ];
    }
}
