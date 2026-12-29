<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_cs_documents') || Schema::hasColumn('ai_cs_documents', 'is_internal')) {
            return;
        }

        Schema::table('ai_cs_documents', function (Blueprint $table): void {
            $table->boolean('is_internal')->default(false)->after('is_enabled');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ai_cs_documents') || ! Schema::hasColumn('ai_cs_documents', 'is_internal')) {
            return;
        }

        Schema::table('ai_cs_documents', function (Blueprint $table): void {
            $table->dropColumn('is_internal');
        });
    }
};
