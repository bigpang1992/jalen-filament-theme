<?php

namespace Jalen\FilamentTheme\Metrics;

use Jalen\FilamentTheme\ComponentCatalog;

/**
 * 多环形图卡片。组件编号：JL-CARD-ROUND。
 *
 * @see ComponentCatalog::CARD_ROUND
 */
class Round extends MetricCard
{
    public string $componentId = ComponentCatalog::CARD_ROUND;

    protected string $view = 'jalen-filament-theme::themes.jalen.metrics.split';

    protected function init(): void
    {
        parent::init();
        $this->useChart();
        $this->height(230);
        $this->chartHeight(180);
        $this->contentWidth(5, 7);
    }

    public function handle(): void
    {
        //
    }

    /**
     * @param  list<int|float>  $data  各环百分比 0–100
     */
    public function withChart(array $data): static
    {
        return $this->chart([
            'series' => array_values($data),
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
                    'hollow' => ['size' => '28%'],
                    'track' => ['margin' => 8],
                    'dataLabels' => [
                        'name' => ['show' => false],
                        'value' => ['show' => false],
                        'total' => ['show' => false],
                    ],
                ],
            ],
            'stroke' => ['lineCap' => 'round'],
            'legend' => ['show' => false],
            'tooltip' => ['enabled' => true],
        ];
    }
}
