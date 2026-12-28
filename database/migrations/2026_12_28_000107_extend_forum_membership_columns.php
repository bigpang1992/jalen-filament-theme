<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MODIFY COLUMN 保留原有索引；DATETIME 不受 2038 年限制。
        Schema::table('forum_memberships', function (Blueprint $table): void {
            $table->dateTime('starts_at')->change();
            $table->dateTime('ends_at')->change();
        });

        Schema::table('forum_membership_plans', function (Blueprint $table): void {
            $table->integer('priority')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('forum_membership_plans', fn (Blueprint $table) => $table->dropColumn('priority'));
        Schema::table('forum_memberships', function (Blueprint $table): void {
            $table->timestamp('starts_at')->change();
            $table->timestamp('ends_at')->change();
        });
    }
};
