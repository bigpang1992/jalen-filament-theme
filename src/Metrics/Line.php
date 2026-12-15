<?php

namespace Jalen\FilamentTheme\Metrics;

use Jalen\FilamentTheme\ComponentCatalog;

/**
 * 线性趋势图卡片。组件编号：JL-CARD-LINE。
 *
 * @see ComponentCatalog::CARD_LINE
 */
class Line extends MetricCard
{
    public string $componentId = ComponentCatalog::CARD_LINE;

    protected string $view = 'jalen-filament-theme::themes.jalen.metrics.line';

    protected string $seriesName = 'Series';

    protected function init(): void
    {
        parent::init();
        $this->useChart();
        $this->height(165);
        $this->chartHeight(70);
        $this->chartMarginTop(5);
    }

    public function handle(): void
    {
        //
    }

    /**
     * @param  list<int|float>  $data
     */
    public function withChart(array $data, ?string $name = null): static
    {
        return $this->chart([
            'series' => [
                [
                    'name' => $name ?? $this->seriesName,
                    'data' => array_values($data),
                ],
            ],
        ]);
    }

    public function withContent(string|int|float $value, ?string $label = null): static
    {
        $safe = e((string) $value);
        $labelHtml = $label !== null ? '<span class="jalen-metric-side-label">'.e($label).'</span>' : '';

        return $this->content(
            <<<HTML
<div class="jalen-metric-value-row">
    <div class="jalen-metric-value">{$safe}</div>
    {$labelHtml}
</div>
HTML
        );
    }

    public function chartStraight(): static
    {
        return $this->chartOption('stroke.curve', 'straight');
    }

    public function chartSmooth(): static
    {
        return $this->chartOption('stroke.curve', 'smooth');
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultChartOptions(): array
    {
        return [
            'chart' => [
                'type' => 'area',
                'sparkline' => ['enabled' => true],
            ],
            'stroke' => ['curve' => 'smooth', 'width' => 2],
            'fill' => [
                'type' => 'gradient',
                'gradient' => [
                    'shadeIntensity' => 1,
                    'opacityFrom' => 0.45,
                    'opacityTo' => 0.05,
                    'stops' => [0, 90, 100],
                ],
            ],
            'tooltip' => ['enabled' => true],
        ];
    }
}
