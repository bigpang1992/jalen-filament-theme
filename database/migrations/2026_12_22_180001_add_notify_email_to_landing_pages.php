<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('landing_pages') || Schema::hasColumn('landing_pages', 'notify_email')) {
            return;
        }

        Schema::table('landing_pages', function (Blueprint $table): void {
            $table->string('notify_email')->nullable()->comment('本页线索通知邮箱，空则用站点设置');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('landing_pages') || ! Schema::hasColumn('landing_pages', 'notify_email')) {
            return;
        }

        Schema::table('landing_pages', function (Blueprint $table): void {
            $table->dropColumn('notify_email');
        });
    }
};
