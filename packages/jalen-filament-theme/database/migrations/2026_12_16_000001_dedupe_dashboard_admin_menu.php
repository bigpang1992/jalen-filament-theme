<?php

use Illuminate\Database\Migrations\Migration;
use Jalen\FilamentTheme\Foundation\Support\AdminMenus;

/**
 * 去掉 AdminMenu 基线中的「仪表盘」(uri=/)，避免与 App\Filament\Pages\Dashboard 双写；
 * Foundation KPI 页改由「系统概览」(uri=system) 进入。
 */
return new class extends Migration
{
    public function up(): void
    {
        AdminMenus::syncBaseline();
    }

    public function down(): void
    {
        // 基线以代码为准；回滚不恢复旧双写项。
    }
};
