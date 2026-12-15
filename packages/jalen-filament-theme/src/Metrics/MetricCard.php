<?php

namespace Jalen\FilamentTheme\Metrics;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Jalen 数据统计卡片基类（对齐 Dcat\Admin\Widgets\Metrics\Card）。
 *
 * 子类在 init() 配标题/下拉，在 handle() 按 option 填 content/chart；
 * 下拉切换走 Livewire，等价于 Dcat 的 API 刷新。
 *
 * 不负责：业务查库口径（由具体 Example / 页面注入）。
 */
abstract class MetricCard extends Component
{
    public string $componentId = '';

    public string $title = '';

    public ?string $subTitle = null;

    /** @var array<string, string> */
    public array $dropdown = [];

    public string $option = '';

    public string|Htmlable $content = '';

    public string|Htmlable|null $footer = null;

    public string|Htmlable|null $header = null;

    public int $height = 165;

    public int $chartHeight = 100;

    public int $chartMarginTop = 0;

    public int $chartMarginBottom = 0;

    public bool $useChart = false;

    /** @var array<string, mixed> */
    public array $chartOptions = [];

    /** @var list<string> */
    public array $chartLabels = [];

    /** @var list<string> */
    public array $chartColors = [];

    /** @var array{0: int, 1: int} 内容列宽 / 图表列宽（1–12） */
    public array $contentWidth = [6, 6];

    protected string $view = 'jalen-filament-theme::themes.jalen.metrics.card';

    public function mount(): void
    {
        $this->init();

        if ($this->option === '' && $this->dropdown !== []) {
            $this->option = (string) array_key_first($this->dropdown);
        }

        $this->handle();
    }

    /**
     * 卡片初始化：标题、下拉、默认图表配置。
     */
    protected function init(): void
    {
        //
    }

    /**
     * 按当前 option（及 parameters）填充内容与图表。
     */
    abstract public function handle(): void;

    /**
     * 下拉切换。
     */
    public function selectOption(string $option): void
    {
        if (! array_key_exists($option, $this->dropdown)) {
            return;
        }

        $this->option = $option;
        $this->handle();
    }

    /**
     * 传给 handle 的额外参数（对齐 Dcat parameters()）。
     *
     * @return array<string, mixed>
     */
    public function parameters(): array
    {
        return [];
    }

    public function title(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function subTitle(?string $subTitle): static
    {
        $this->subTitle = $subTitle;

        return $this;
    }

    /**
     * @param  array<string, string>  $dropdown
     */
    public function dropdown(array $dropdown): static
    {
        $this->dropdown = $dropdown;

        return $this;
    }

    public function content(string|Htmlable $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function footer(string|Htmlable|null $footer): static
    {
        $this->footer = $footer;

        return $this;
    }

    public function header(string|Htmlable|null $header): static
    {
        $this->header = $header;

        return $this;
    }

    public function height(int $height): static
    {
        $this->height = $height;

        return $this;
    }

    public function chartHeight(int $height): static
    {
        $this->chartHeight = $height;

        return $this;
    }

    public function chartMarginTop(int $margin): static
    {
        $this->chartMarginTop = $margin;

        return $this;
    }

    public function chartMarginBottom(int $margin): static
    {
        $this->chartMarginBottom = $margin;

        return $this;
    }

    public function useChart(bool $use = true): static
    {
        $this->useChart = $use;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function chart(array $options): static
    {
        $this->useChart = true;
        $this->chartOptions = array_replace_recursive($this->chartOptions, $options);

        return $this;
    }

    public function chartOption(string $key, mixed $value): static
    {
        $this->useChart = true;
        data_set($this->chartOptions, $key, $value);

        return $this;
    }

    /**
     * @param  string|list<string>  $labels
     */
    public function chartLabels(string|array $labels): static
    {
        $this->chartLabels = is_array($labels) ? array_values($labels) : [$labels];

        return $this;
    }

    /**
     * @param  string|list<string>  $colors
     */
    public function chartColors(string|array $colors): static
    {
        $this->chartColors = is_array($colors) ? array_values($colors) : [$colors];

        return $this;
    }

    public function contentWidth(int $content, int $chart): static
    {
        $this->contentWidth = [
            max(1, min(12, $content)),
            max(1, min(12, $chart)),
        ];

        return $this;
    }

    /**
     * ApexCharts 最终 options（合并默认 + 标签/颜色）。
     *
     * @return array<string, mixed>
     */
    public function resolvedChartOptions(): array
    {
        $options = array_replace_recursive($this->defaultChartOptions(), $this->chartOptions);

        if ($this->chartLabels !== []) {
            $options['labels'] = $this->chartLabels;
        }

        if ($this->chartColors !== []) {
            $options['colors'] = $this->chartColors;
        }

        $options['chart'] = array_replace_recursive(
            $options['chart'] ?? [],
            [
                'height' => $this->chartHeight,
                'toolbar' => ['show' => false],
                'fontFamily' => 'inherit',
                'background' => 'transparent',
            ],
        );

        return $options;
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultChartOptions(): array
    {
        return [
            'chart' => [
                'type' => 'line',
                'sparkline' => ['enabled' => true],
            ],
            'stroke' => ['curve' => 'smooth', 'width' => 2],
            'tooltip' => ['enabled' => true],
        ];
    }

    public function render(): View
    {
        return view($this->view, [
            'card' => $this,
        ]);
    }
}
