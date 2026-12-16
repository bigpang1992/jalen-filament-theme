<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    if (! Schema::hasTable('foundation_site_settings')) {
      return;
    }

    Schema::table('foundation_site_settings', function (Blueprint $table): void {
      if (! Schema::hasColumn('foundation_site_settings', 'announcement')) {
        $table->string('announcement', 500)->nullable()->comment('前台公告条（纯文本）');
      }

      if (! Schema::hasColumn('foundation_site_settings', 'front_maintenance')) {
        $table->boolean('front_maintenance')->default(false)->comment('前台维护模式（后台不受影响）');
      }

      if (! Schema::hasColumn('foundation_site_settings', 'maintenance_message')) {
        $table->string('maintenance_message', 500)->nullable()->comment('维护页提示语');
      }
    });
  }

  public function down(): void
  {
    if (! Schema::hasTable('foundation_site_settings')) {
      return;
    }

    Schema::table('foundation_site_settings', function (Blueprint $table): void {
      $table->dropColumn(['announcement', 'front_maintenance', 'maintenance_message']);
    });
  }
};
