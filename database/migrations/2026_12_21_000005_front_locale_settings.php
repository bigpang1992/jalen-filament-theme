<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('jalen_site_runtime')) {
            return;
        }

        Schema::table('jalen_site_runtime', function (Blueprint $table): void {
            if (! Schema::hasColumn('jalen_site_runtime', 'front_i18n_enabled')) {
                $table->boolean('front_i18n_enabled')->default(true);
            }
            if (! Schema::hasColumn('jalen_site_runtime', 'front_default_locale')) {
                $table->string('front_default_locale', 16)->default('zh_CN');
            }
            if (! Schema::hasColumn('jalen_site_runtime', 'front_locales')) {
                $table->json('front_locales')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('jalen_site_runtime')) {
            return;
        }

        Schema::table('jalen_site_runtime', function (Blueprint $table): void {
            foreach (['front_i18n_enabled', 'front_default_locale', 'front_locales'] as $column) {
                if (Schema::hasColumn('jalen_site_runtime', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
