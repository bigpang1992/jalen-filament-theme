<?php

namespace Jalen\FilamentTheme\Metrics\Examples;

use Jalen\FilamentTheme\Metrics\SingleRound;

/**
 * SingleRound 示例。
 */
class TicketSupport extends SingleRound
{
    protected function init(): void
    {
        parent::init();
        $this->title('工单支持');
        $this->subTitle('解决率');
        $this->chartColors(['#495abf']);
        $this->chartLabels(['已解决']);
    }

    public function handle(): void
    {
        $this->withChart(86);
        $this->footer('<span class="jalen-metric-trend is-up">↑ 4% 较上周</span>');
    }
}

