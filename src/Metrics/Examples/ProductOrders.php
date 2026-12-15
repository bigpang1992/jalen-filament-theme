<?php

namespace Jalen\FilamentTheme\Metrics\Examples;

use Jalen\FilamentTheme\Metrics\Round;

/**
 * Round 多环示例。
 */
class ProductOrders extends Round
{
    /** @var list<string> */
    protected array $orderLabels = ['已完成', '待处理', '已拒绝'];

    protected function init(): void
    {
        parent::init();
        $this->title('商品订单');
        $this->dropdown([
            '7' => '最近 7 天',
            '28' => '最近 28 天',
            '30' => '最近一个月',
            '365' => '最近一年',
        ]);
        $this->chartLabels($this->orderLabels);
        $this->chartColors(['#5c6bc6', '#dda451', '#ea5455']);
    }

    public function handle(): void
    {
        $finished = match ($this->option) {
            '365' => 78, '30' => 70, '28' => 68, default => 70,
        };
        $pending = match ($this->option) {
            '365' => 14, '30' => 20, '28' => 22, default => 20,
        };
        $rejected = match ($this->option) {
            '365' => 8, '30' => 10, '28' => 10, default => 10,
        };

        $this->withChart([$finished, $pending, $rejected]);
        $this->content($this->legendHtml($finished, $pending, $rejected));
    }

    private function legendHtml(int $finished, int $pending, int $rejected): string
    {
        $rows = [
            [$this->orderLabels[0], $finished, '#5c6bc6'],
            [$this->orderLabels[1], $pending, '#dda451'],
            [$this->orderLabels[2], $rejected, '#ea5455'],
        ];

        $html = '<div class="jalen-metric-legend">';
        foreach ($rows as [$label, $value, $color]) {
            $safeLabel = e($label);
            $html .= <<<HTML
<div class="jalen-metric-legend-row">
    <span class="jalen-metric-dot" style="background:{$color}"></span>
    <span class="jalen-metric-legend-label">{$safeLabel}</span>
    <strong>{$value}%</strong>
</div>
HTML;
        }

        return $html.'</div>';
    }
}

