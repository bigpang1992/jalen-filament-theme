<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forum_notifications', function (Blueprint $table): void {
            $table->index(['customer_id', 'type', 'post_id'], 'forum_notifications_dedupe');
        });
        Schema::table('forum_posts', function (Blueprint $table): void {
            $table->string('deleted_from', 16)->nullable();
            $table->index(['thread_id', 'customer_id', 'status'], 'forum_posts_thread_author');
        });
        Schema::table('forum_credit_logs', function (Blueprint $table): void {
            $table->index(['customer_id', 'created_at'], 'forum_credit_logs_recent');
        });
    }

    public function down(): void
    {
        Schema::table('forum_notifications', fn (Blueprint $table) => $table->dropIndex('forum_notifications_dedupe'));
        Schema::table('forum_posts', function (Blueprint $table): void {
            $table->dropIndex('forum_posts_thread_author');
            $table->dropColumn('deleted_from');
        });
        Schema::table('forum_credit_logs', fn (Blueprint $table) => $table->dropIndex('forum_credit_logs_recent'));
    }
};
