<?php

namespace Jalen\FilamentTheme\Metrics\Examples;

use Jalen\FilamentTheme\Metrics\Bar;

/**
 * Bar 卡片示例。
 */
class Sessions extends Bar
{
    protected function init(): void
    {
        parent::init();
        $this->title('平均会话');
        $this->dropdown([
            '7' => '最近 7 天',
            '28' => '最近 28 天',
            '30' => '最近一个月',
            '365' => '最近一年',
        ]);
        $this->chartColors([
            '#b9c3cd',
            '#b9c3cd',
            '#5c6bc6',
            '#b9c3cd',
            '#b9c3cd',
            '#b9c3cd',
            '#b9c3cd',
        ]);
    }

    public function handle(): void
    {
        match ($this->option) {
            '365' => $this
                ->withContent((string) mt_rand(8, 20).'k', '+'.mt_rand(1, 9).'.'.mt_rand(0, 9).'%')
                ->withChart([['name' => '会话', 'data' => [40, 60, 80, 110, 90, 70, 50]]]),
            '30', '28' => $this
                ->withContent((string) mt_rand(3, 6).'k', '+'.mt_rand(2, 8).'.'.mt_rand(0, 9).'%')
                ->withChart([['name' => '会话', 'data' => [55, 95, 180, 140, 110, 80, 40]]]),
            default => $this
                ->withContent('2.7k', '+5.2%')
                ->withChart([['name' => '会话', 'data' => [75, 125, 225, 175, 125, 75, 25]]]),
        };
    }
}

