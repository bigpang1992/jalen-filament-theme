<?php

namespace App\Support;

/**
 * 演示模块（商店 / 人力资源 / 项目 / 博客）总开关。
 *
 * 兼容旧入口：JALEN_DEMO_MODULES + 目录是否存在。
 * 现已收编进站点类型 / AppModules：仅 starter 且总闸打开时启用。
 * 代码清理清单见 `php artisan jalen:demo:strip`。
 */
final class DemoModules
{
    public static function enabled(): bool
    {
        return AppModules::anyDemoEnabled();
    }
}
