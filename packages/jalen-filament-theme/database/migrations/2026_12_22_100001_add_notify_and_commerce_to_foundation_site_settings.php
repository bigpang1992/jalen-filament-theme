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
      if (! Schema::hasColumn('foundation_site_settings', 'notify_email')) {
        $table->string('notify_email')->nullable()->comment('新线索/留言通知邮箱');
      }
      if (! Schema::hasColumn('foundation_site_settings', 'currency_code')) {
        $table->string('currency_code', 8)->default('CNY')->comment('站点货币代码');
      }
      if (! Schema::hasColumn('foundation_site_settings', 'tax_rate')) {
        $table->decimal('tax_rate', 5, 2)->default(0)->comment('税率百分比，如 6 表示 6%');
      }
    });
  }

  public function down(): void
  {
    if (! Schema::hasTable('foundation_site_settings')) {
      return;
    }

    $drop = array_values(array_filter(
      ['notify_email', 'currency_code', 'tax_rate'],
      fn (string $column): bool => Schema::hasColumn('foundation_site_settings', $column),
    ));
    if ($drop !== []) {
      Schema::table('foundation_site_settings', function (Blueprint $table) use ($drop): void {
        $table->dropColumn($drop);
      });
    }
  }
};
