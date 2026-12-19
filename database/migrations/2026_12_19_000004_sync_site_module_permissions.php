<?php

use App\Support\AppModules;
use Illuminate\Database\Migrations\Migration;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;

return new class extends Migration
{
    public function up(): void
    {
        AppModules::applyRuntimeConfig();
        AdminPermissions::sync();
    }

    public function down(): void
    {
        // 权限点保留，避免回滚误伤角色绑定。
    }
};
