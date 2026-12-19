<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var list<string> */
    private array $tables = [
        'cms_channels',
        'cms_pages',
        'cms_articles',
        'cms_cases',
        'cms_profiles',
        'cms_links',
        'landing_pages',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'i18n')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->json('i18n')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'i18n')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropColumn('i18n');
            });
        }
    }
};
