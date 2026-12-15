<?php

namespace Jalen\FilamentTheme\Metrics\Examples;

use Jalen\FilamentTheme\Metrics\Donut;

/**
 * Donut 卡片示例。
 */
class NewDevices extends Donut
{
    /** @var list<string> */
    protected array $deviceLabels = ['桌面端', '移动端'];

    protected function init(): void
    {
        parent::init();
        $this->title('新增设备');
        $this->subTitle('最近 30 天');
        $this->chartLabels($this->deviceLabels);
        $this->chartColors(['#5c6bc6', '#7886d2']);
    }

    public function handle(): void
    {
        $desktop = 44.9;
        $mobile = 28.6;
        $this->withChart([$desktop, $mobile]);
        $this->content($this->legendHtml($desktop, $mobile));
    }

    private function legendHtml(float $desktop, float $mobile): string
    {
        $l0 = e($this->deviceLabels[0]);
        $l1 = e($this->deviceLabels[1]);

        return <<<HTML
<div class="jalen-metric-legend">
    <div class="jalen-metric-legend-row">
        <span class="jalen-metric-dot" style="background:#5c6bc6"></span>
        <span class="jalen-metric-legend-label">{$l0}</span>
        <strong>{$desktop}</strong>
    </div>
    <div class="jalen-metric-legend-row">
        <span class="jalen-metric-dot" style="background:#7886d2"></span>
        <span class="jalen-metric-legend-label">{$l1}</span>
        <strong>{$mobile}</strong>
    </div>
</div>
HTML;
    }
}

