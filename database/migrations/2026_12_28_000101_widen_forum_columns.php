<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forum_posts', function (Blueprint $table): void {
            $table->mediumText('body')->change();
        });
        Schema::table('forum_profiles', function (Blueprint $table): void {
            $table->dateTime('status_until')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('forum_posts', function (Blueprint $table): void {
            $table->text('body')->change();
        });
        Schema::table('forum_profiles', function (Blueprint $table): void {
            $table->timestamp('status_until')->nullable()->change();
        });
    }
};
