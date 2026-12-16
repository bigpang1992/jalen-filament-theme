<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    if (! Schema::hasTable('admin_users')) {
      return;
    }

    Schema::table('admin_users', function (Blueprint $table): void {
      if (! Schema::hasColumn('admin_users', 'app_authentication_secret')) {
        $table->text('app_authentication_secret')->nullable()->comment('TOTP 密钥（APP_KEY 加密）');
      }

      if (! Schema::hasColumn('admin_users', 'app_authentication_recovery_codes')) {
        $table->text('app_authentication_recovery_codes')->nullable()->comment('TOTP 恢复码（APP_KEY 加密）');
      }
    });
  }

  public function down(): void
  {
    if (! Schema::hasTable('admin_users')) {
      return;
    }

    Schema::table('admin_users', function (Blueprint $table): void {
      $table->dropColumn(['app_authentication_secret', 'app_authentication_recovery_codes']);
    });
  }
};
