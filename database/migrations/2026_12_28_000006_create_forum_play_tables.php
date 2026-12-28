<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forum_threads', function (Blueprint $table): void {
            $table->unsignedInteger('bounty')->default(0);
            $table->unsignedBigInteger('bounty_post_id')->nullable();
            $table->timestamp('bounty_closed_at')->nullable();
            $table->dateTime('sticky_until')->nullable();
            $table->dateTime('highlight_until')->nullable();
            $table->string('highlight_color', 16)->nullable();
            $table->index(['status', 'created_at']);
            $table->index(['status', 'is_digest', 'last_posted_at'], 'forum_threads_digest');
            $table->index('bounty');
            $table->index(['customer_id', 'status', 'is_digest'], 'forum_threads_author_digest');
        });

        Schema::table('forum_posts', function (Blueprint $table): void {
            $table->integer('rating_total')->default(0);
            $table->unsignedInteger('rating_count')->default(0);
        });

        Schema::create('forum_ratings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained('forum_posts')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->integer('score');
            $table->string('reason', 120)->nullable();
            $table->timestamps();
            $table->unique(['post_id', 'customer_id']);
            $table->index(['customer_id', 'created_at']);
        });

        Schema::create('forum_medals', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 60);
            $table->string('description', 255)->nullable();
            $table->json('i18n')->nullable();
            $table->string('icon', 16)->default('star');
            $table->string('color', 16)->default('gold');
            $table->string('condition', 24)->default('manual');
            $table->unsignedInteger('threshold')->default(0);
            $table->boolean('is_active')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'condition']);
        });

        Schema::create('forum_user_medals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('medal_id')->constrained('forum_medals')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->unique(['medal_id', 'customer_id']);
            $table->index('customer_id');
        });

        Schema::create('forum_props', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 60);
            $table->string('description', 255)->nullable();
            $table->json('i18n')->nullable();
            $table->string('effect', 24);
            $table->unsignedInteger('price')->default(10);
            $table->unsignedInteger('duration_hours')->default(24);
            $table->unsignedInteger('stock')->nullable();
            $table->unsignedInteger('daily_limit')->default(0);
            $table->unsignedInteger('min_exp')->default(0);
            $table->boolean('is_active')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'sort']);
        });

        Schema::create('forum_user_props', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('prop_id')->constrained('forum_props')->cascadeOnDelete();
            $table->unsignedInteger('qty')->default(0);
            $table->timestamps();
            $table->unique(['customer_id', 'prop_id']);
        });

        Schema::create('forum_prop_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('prop_id')->nullable()->constrained('forum_props')->nullOnDelete();
            $table->string('effect', 24);
            $table->string('action', 16);
            $table->unsignedInteger('qty')->default(1);
            $table->unsignedInteger('cost')->default(0);
            $table->unsignedBigInteger('thread_id')->nullable();
            $table->string('detail', 255)->nullable();
            $table->string('request_token', 40)->nullable()->unique();
            $table->timestamps();
            $table->index(['customer_id', 'prop_id', 'action', 'created_at'], 'forum_prop_logs_daily');
        });
    }

    public function down(): void
    {
        foreach (['forum_prop_logs', 'forum_user_props', 'forum_props', 'forum_user_medals', 'forum_medals', 'forum_ratings'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('forum_posts', fn (Blueprint $table) => $table->dropColumn(['rating_total', 'rating_count']));
        Schema::table('forum_threads', function (Blueprint $table): void {
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex('forum_threads_digest');
            $table->dropIndex(['bounty']);
            $table->dropIndex('forum_threads_author_digest');
            $table->dropColumn(['bounty', 'bounty_post_id', 'bounty_closed_at', 'sticky_until', 'highlight_until', 'highlight_color']);
        });
    }
};
