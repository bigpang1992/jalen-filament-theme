<?php

use Illuminate\Database\Migrations\Migration;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;

return new class extends Migration
{
    public function up(): void
    {
        AdminPermissions::sync();
    }

    public function down(): void
    {
        // 权限点保留；回滚不删除业务权限，避免误伤角色绑定。
    }
};
