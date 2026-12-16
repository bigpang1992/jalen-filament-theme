<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\Ai\Providers\AiProviderCatalog;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('foundation_ai_settings')) {
            return;
        }

        if (! Schema::hasColumn('foundation_ai_settings', 'provider')) {
            Schema::table('foundation_ai_settings', function (Blueprint $table): void {
                $table->string('provider', 40)->default('deepseek')->after('enabled')->comment('厂商预设 key');
            });
        }

        if (Schema::hasColumn('foundation_ai_settings', 'base_url')) {
            $rows = DB::table('foundation_ai_settings')->get(['id', 'base_url', 'provider']);
            foreach ($rows as $row) {
                $provider = filled($row->provider ?? null) && (string) $row->provider !== 'deepseek'
                    ? (string) $row->provider
                    : AiProviderCatalog::inferFromBaseUrl($row->base_url ?? null);

                DB::table('foundation_ai_settings')->where('id', $row->id)->update([
                    'provider' => $provider ?: 'custom',
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('foundation_ai_settings') && Schema::hasColumn('foundation_ai_settings', 'provider')) {
            Schema::table('foundation_ai_settings', function (Blueprint $table): void {
                $table->dropColumn('provider');
            });
        }
    }
};
