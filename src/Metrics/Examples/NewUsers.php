<?php

namespace Jalen\FilamentTheme\Metrics\Examples;

use Jalen\FilamentTheme\Metrics\Line;

/**
 * Line 卡片示例。
 */
class NewUsers extends Line
{
    protected string $seriesName = '新增用户';

    protected function init(): void
    {
        parent::init();
        $this->title('新增用户');
        $this->dropdown([
            '7' => '最近 7 天',
            '28' => '最近 28 天',
            '30' => '最近一个月',
            '365' => '最近一年',
        ]);
        $this->chartColors(['#5c6bc6']);
    }

    public function handle(): void
    {
        $gen = function (int $len, int $min = 10, int $max = 300): array {
            $out = [];
            for ($i = 0; $i <= $len; $i++) {
                $out[] = mt_rand($min, $max);
            }

            return $out;
        };

        match ($this->option) {
            '365' => $this->withContent(mt_rand(1000, 5000).'k', '新增用户')->withChart($gen(30)),
            '30' => $this->withContent(mt_rand(400, 1000).'k', '新增用户')->withChart($gen(30)),
            '28' => $this->withContent(mt_rand(400, 1000).'k', '新增用户')->withChart($gen(28)),
            default => $this->withContent('89.2k', '新增用户')->withChart([28, 40, 36, 52, 38, 60, 55]),
        };
    }
}

