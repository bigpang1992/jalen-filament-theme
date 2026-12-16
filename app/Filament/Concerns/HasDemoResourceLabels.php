<?php

namespace App\Filament\Concerns;

use UnitEnum;

/**
 * Demo Resource 导航 / 模型标签；优先走 lang/admin.php，回退中文常量。
 */
trait HasDemoResourceLabels
{
    private const GROUP_KEYS = [
        '商店' => 'shop',
        '人力资源' => 'hr',
        '项目' => 'projects',
        '博客' => 'blog',
        '会员' => 'members',
        '权限管理' => 'rbac',
        '系统' => 'system',
    ];

    private const NAV_KEYS = [
        '商品' => 'products',
        '订单' => 'orders',
        '客户' => 'customers',
        '商品分类' => 'product_categories',
        '品牌' => 'brands',
        '工时表' => 'timesheets',
        '任务' => 'tasks',
        '项目' => 'projects',
        '请假申请' => 'leave_requests',
        '报销' => 'expenses',
        '员工' => 'employees',
        '部门' => 'departments',
        '文章' => 'posts',
        '文章分类' => 'post_categories',
        '作者' => 'authors',
    ];

    public static function getNavigationLabel(): string
    {
        $label = static::$demoNavLabel ?? null;

        if (is_string($label) && isset(self::NAV_KEYS[$label])) {
            return (string) __('admin.nav.'.self::NAV_KEYS[$label]);
        }

        return $label ?? parent::getNavigationLabel();
    }

    public static function getModelLabel(): string
    {
        $label = static::$demoModelLabel ?? null;

        if (is_string($label) && isset(self::NAV_KEYS[$label])) {
            return (string) __('admin.nav.'.self::NAV_KEYS[$label]);
        }

        return $label ?? parent::getModelLabel();
    }

    public static function getPluralModelLabel(): string
    {
        $label = static::$demoPluralModelLabel
            ?? static::$demoModelLabel
            ?? null;

        if (is_string($label) && isset(self::NAV_KEYS[$label])) {
            return (string) __('admin.nav.'.self::NAV_KEYS[$label]);
        }

        return $label ?? parent::getPluralModelLabel();
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        $group = static::$navigationGroup ?? null;

        if (is_string($group) && isset(self::GROUP_KEYS[$group])) {
            return (string) __('admin.group.'.self::GROUP_KEYS[$group]);
        }

        return $group;
    }
}
