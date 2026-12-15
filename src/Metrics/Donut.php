<?php

namespace Jalen\FilamentTheme\Metrics;

use Jalen\FilamentTheme\ComponentCatalog;

/**
 * 圆环图卡片。组件编号：JL-CARD-DONUT。
 *
 * @see ComponentCatalog::CARD_DONUT
 */
class Donut extends MetricCard
{
    public string $componentId = ComponentCatalog::CARD_DONUT;

    protected string $view = 'jalen-filament-theme::themes.jalen.metrics.split';

    protected function init(): void
    {
        parent::init();
        $this->useChart();
        $this->height(183);
        $this->chartHeight(140);
        $this->contentWidth(6, 6);
    }

    public function handle(): void
    {
        //
    }

    /**
     * @param  list<int|float>  $data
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
                'type' => 'donut',
                'sparkline' => ['enabled' => false],
            ],
            'legend' => ['show' => false],
            'dataLabels' => ['enabled' => false],
            'plotOptions' => [
                'pie' => [
                    'donut' => [
                        'size' => '70%',
                    ],
                ],
            ],
            'stroke' => ['width' => 0],
            'tooltip' => ['enabled' => true],
        ];
    }
}
