<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cms_profiles') || Schema::hasColumn('cms_profiles', 'stats')) {
            return;
        }

        Schema::table('cms_profiles', function (Blueprint $table): void {
            $table->json('stats')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('cms_profiles') || ! Schema::hasColumn('cms_profiles', 'stats')) {
            return;
        }

        Schema::table('cms_profiles', function (Blueprint $table): void {
            $table->dropColumn('stats');
        });
    }
};
