<?php

namespace Jalen\FilamentTheme\Metrics\Examples;

use Jalen\FilamentTheme\Metrics\RadialBar;

/**
 * RadialBar 示例。
 */
class GoalCompletion extends RadialBar
{
    protected function init(): void
    {
        parent::init();
        $this->title('目标完成率');
        $this->subTitle('本月');
        $this->chartColors(['#5c6bc6']);
        $this->chartLabels(['目标']);
    }

    public function handle(): void
    {
        $percent = 72;
        $this->withChart($percent);
        $this->content(
            '<div class="jalen-metric-split-copy">'
            .'<div class="jalen-metric-value">'.$percent.'%</div>'
            .'<div class="jalen-metric-delta is-success"><strong>+8.4%</strong> <span>较上月</span></div>'
            .'</div>'
        );
    }
}

