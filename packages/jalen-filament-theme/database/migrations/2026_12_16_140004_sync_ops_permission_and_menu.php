<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\Foundation\Support\AdminMenus;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;

return new class extends Migration
{
  public function up(): void
  {
    if (Schema::hasTable('admin_permissions')) {
      AdminPermissions::sync();
    }

    AdminMenus::ensureSystemChild('运维状态', 'heroicon-o-server-stack', 'ops-status');
  }

  public function down(): void
  {
    //
  }
};
