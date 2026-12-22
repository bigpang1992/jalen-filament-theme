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
            if (! Schema::hasColumn('foundation_site_settings', 'notify_enabled')) {
                $table->boolean('notify_enabled')->default(true)->comment('新线索/留言是否发邮件');
            }
            if (! Schema::hasColumn('foundation_site_settings', 'favicon')) {
                $table->string('favicon')->nullable()->comment('站点图标');
            }
            if (! Schema::hasColumn('foundation_site_settings', 'visual_edit_enabled')) {
                $table->boolean('visual_edit_enabled')->default(false)->comment('前台可视化编辑总开关');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('foundation_site_settings')) {
            return;
        }

        $drop = array_values(array_filter(
            ['notify_enabled', 'favicon', 'visual_edit_enabled'],
            fn (string $column): bool => Schema::hasColumn('foundation_site_settings', $column),
        ));
        if ($drop !== []) {
            Schema::table('foundation_site_settings', function (Blueprint $table) use ($drop): void {
                $table->dropColumn($drop);
            });
        }
    }
};
