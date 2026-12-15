<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Support\AdminCredentials;
use Jalen\FilamentTheme\Foundation\Support\AdminMenus;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;

return new class extends Migration
{
  public function up(): void
  {
    if (! Schema::hasTable('admin_roles')) {
      return;
    }

    AdminPermissions::sync();

    $roleId = DB::table('admin_roles')->where('slug', 'administrator')->value('id');

    if (! $roleId) {
      $roleId = DB::table('admin_roles')->insertGetId([
        'name' => 'Administrator',
        'slug' => 'administrator',
        'created_at' => now(),
        'updated_at' => now(),
      ]);
    }

    if (Schema::hasTable('admin_users')) {
      $username = (string) config('jalen-foundation.admin_username', AdminCredentials::USERNAME);
      $admin = AdminUser::query()->where('username', $username)->first();

      if (! $admin) {
        $admin = new AdminUser();
        $admin->username = $username;
        $admin->password = (string) config(
          'jalen-foundation.admin_password',
          AdminCredentials::INITIAL_PASSWORD,
        );
        $admin->name = 'Administrator';
        $admin->save();
      }

      $bound = DB::table('admin_role_users')
        ->where('user_id', $admin->id)
        ->where('role_id', $roleId)
        ->exists();

      if (! $bound) {
        DB::table('admin_role_users')->insert([
          'role_id' => $roleId,
          'user_id' => $admin->id,
        ]);
      }
    }

    if (Schema::hasTable('admin_menu')) {
      AdminMenus::syncBaseline();
    }
  }

  public function down(): void
  {
    //
  }
};