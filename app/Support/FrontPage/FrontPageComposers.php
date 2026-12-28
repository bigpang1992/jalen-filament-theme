<?php

declare(strict_types=1);

namespace App\Support\FrontPage;

use App\Support\Mobile\FrontView;
use Illuminate\Support\Facades\View;
use Illuminate\View\View as ViewInstance;

/** 电脑版与移动版共用的页面数据组装。 */
final class FrontPageComposers
{
    private const AREAS = [
        ContentPages::class,
        ShopPages::class,
        AccountPages::class,
        ForumPages::class,
    ];

    public static function register(): void
    {
        $builders = [];
        foreach (self::AREAS as $area) {
            foreach ($area::map() as $view => $build) {
                $builders[$view] = $build;
                $builders[FrontView::mobileName($view)] = $build;
            }
        }
        if ($builders === []) {
            return;
        }

        // 用通配注册，保证排在品牌信息注入之后。
        View::composer('front.*', static function (ViewInstance $instance) use ($builders): void {
            $build = $builders[$instance->name()] ?? null;
            if ($build !== null) {
                $instance->with($build($instance->getData()));
            }
        });
    }
}
