<?php

namespace App\Support;

/**
 * 演示模块（商店 / 人力资源 / 项目 / 博客）总开关：JALEN_DEMO_MODULES。
 *
 * 关闭后：Resource / 仪表盘页不被 Panel 发现，权限点不再同步。代码清理清单见 `php artisan jalen:demo:strip`。
 */
final class DemoModules
{
    public static function enabled(): bool
    {
        return (bool) config('jalen-foundation.demo_modules', true);
    }
}
