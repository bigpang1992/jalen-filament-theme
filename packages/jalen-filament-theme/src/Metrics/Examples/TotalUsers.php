<?php

namespace Jalen\FilamentTheme\Metrics\Examples;

use Jalen\FilamentTheme\Metrics\Card;

/**
 * 基础卡片示例。
 */
class TotalUsers extends Card
{
    protected function init(): void
    {
        parent::init();
        $this->title('用户总量');
        $this->dropdown([
            '7' => '最近 7 天',
            '28' => '最近 28 天',
            '30' => '最近一个月',
            '365' => '最近一年',
        ]);
    }

    public function handle(): void
    {
        match ($this->option) {
            '365' => $this->withContent(mt_rand(600, 1500))->down(mt_rand(1, 30)),
            '30' => $this->withContent(mt_rand(170, 250))->up(mt_rand(12, 50)),
            '28' => $this->withContent(mt_rand(155, 200))->up(mt_rand(5, 50)),
            default => $this->withContent(143)->up(15),
        };
    }
}

