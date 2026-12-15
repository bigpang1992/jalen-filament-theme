<?php

use Illuminate\Database\Migrations\Migration;
use Jalen\FilamentTheme\Foundation\Support\AdminMenus;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;

/**
 * 补齐「会员」菜单与权限点，并重同步侧栏基线。
 */
return new class extends Migration
{
    public function up(): void
    {
        AdminPermissions::sync();
        AdminMenus::syncBaseline();
    }

    public function down(): void
    {
        // 基线以代码为准；回滚不删权限点，避免误伤业务扩展。
    }
};
