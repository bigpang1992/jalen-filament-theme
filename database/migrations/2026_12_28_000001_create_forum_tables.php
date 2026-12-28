<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forum_settings', function (Blueprint $table): void {
            $table->id();
            $table->json('data')->nullable();
            $table->timestamps();
        });

        Schema::create('forum_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->json('i18n')->nullable();
            $table->boolean('is_level')->default(true);
            $table->unsignedInteger('min_exp')->default(0);
            $table->boolean('can_view')->default(true);
            $table->boolean('can_post')->default(true);
            $table->boolean('can_reply')->default(true);
            $table->boolean('can_upload')->default(true);
            $table->unsignedInteger('daily_thread_limit')->default(0);
            $table->unsignedInteger('daily_reply_limit')->default(0);
            $table->foreignId('shop_customer_group_id')->nullable()->constrained('shop_customer_groups')->nullOnDelete();
            $table->integer('sort')->default(0);
            $table->timestamps();
            $table->index(['is_level', 'min_exp']);
        });

        Schema::create('forum_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->unique()->constrained('customers')->cascadeOnDelete();
            $table->string('username', 40)->unique();
            $table->string('signature', 200)->nullable();
            $table->unsignedInteger('exp')->default(0);
            $table->unsignedInteger('credit')->default(0);
            $table->foreignId('group_id')->nullable()->constrained('forum_groups')->nullOnDelete();
            $table->boolean('group_locked')->default(false);
            $table->string('status', 16)->default('active');
            $table->timestamp('status_until')->nullable();
            $table->unsignedInteger('thread_count')->default(0);
            $table->unsignedInteger('reply_count')->default(0);
            $table->date('last_checkin_on')->nullable();
            $table->unsignedInteger('checkin_streak')->default(0);
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('forum_boards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('forum_boards')->nullOnDelete();
            $table->unsignedTinyInteger('depth')->default(1);
            $table->string('slug', 80)->unique();
            $table->string('name', 80);
            $table->string('description', 255)->nullable();
            $table->json('i18n')->nullable();
            $table->string('access_mode', 16)->default('public');
            $table->unsignedInteger('min_exp')->default(0);
            $table->foreignId('required_group_id')->nullable()->constrained('forum_groups')->nullOnDelete();
            $table->boolean('is_visible')->default(true);
            $table->integer('sort')->default(0);
            $table->unsignedInteger('thread_count')->default(0);
            $table->unsignedInteger('post_count')->default(0);
            $table->unsignedBigInteger('last_thread_id')->nullable();
            $table->timestamp('last_posted_at')->nullable();
            $table->timestamps();
            $table->index(['parent_id', 'sort']);
        });

        Schema::create('forum_thread_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('board_id')->constrained('forum_boards')->cascadeOnDelete();
            $table->string('name', 60);
            $table->json('i18n')->nullable();
            $table->integer('sort')->default(0);
            $table->timestamps();
            $table->index(['board_id', 'sort']);
        });

        Schema::create('forum_threads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('board_id')->constrained('forum_boards')->cascadeOnDelete();
            $table->foreignId('type_id')->nullable()->constrained('forum_thread_types')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('excerpt', 255)->nullable();
            $table->string('status', 16)->default('published');
            $table->boolean('is_sticky')->default(false);
            $table->boolean('is_digest')->default(false);
            $table->boolean('is_closed')->default(false);
            $table->unsignedInteger('view_count')->default(0);
            $table->unsignedInteger('reply_count')->default(0);
            $table->unsignedInteger('like_count')->default(0);
            $table->unsignedInteger('favorite_count')->default(0);
            $table->unsignedInteger('last_floor')->default(1);
            $table->timestamp('last_posted_at')->nullable();
            $table->foreignId('last_poster_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->decimal('price', 10, 2)->default(0);
            $table->text('preview')->nullable();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('paid_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->timestamps();
            $table->index(['board_id', 'status', 'is_sticky', 'last_posted_at'], 'forum_threads_board_list');
            $table->index(['status', 'last_posted_at']);
            $table->index(['status', 'reply_count']);
            $table->index(['customer_id', 'created_at']);
        });

        Schema::create('forum_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('thread_id')->constrained('forum_threads')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->unsignedInteger('floor')->default(1);
            $table->boolean('is_first')->default(false);
            $table->text('body');
            $table->foreignId('quote_post_id')->nullable()->constrained('forum_posts')->nullOnDelete();
            $table->string('status', 16)->default('published');
            $table->unsignedInteger('like_count')->default(0);
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
            $table->unique(['thread_id', 'floor']);
            $table->index(['thread_id', 'status', 'floor']);
            $table->index(['customer_id', 'is_first', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('forum_likes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained('forum_posts')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['post_id', 'customer_id']);
        });

        Schema::create('forum_favorites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('thread_id')->constrained('forum_threads')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['thread_id', 'customer_id']);
            $table->index(['customer_id', 'created_at']);
        });

        Schema::create('forum_moderators', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('board_id')->constrained('forum_boards')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['board_id', 'customer_id']);
        });

        Schema::create('forum_moderation_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->foreignId('board_id')->nullable()->constrained('forum_boards')->nullOnDelete();
            $table->unsignedBigInteger('thread_id')->nullable();
            $table->unsignedBigInteger('post_id')->nullable();
            $table->string('action', 32);
            $table->string('reason', 255)->nullable();
            $table->timestamps();
            $table->index(['board_id', 'created_at']);
            $table->index('thread_id');
        });

        Schema::create('forum_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained('forum_posts')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('reason', 255);
            $table->string('status', 16)->default('pending');
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->unique(['post_id', 'customer_id']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('forum_sensitive_words', function (Blueprint $table): void {
            $table->id();
            $table->string('word', 60)->unique();
            $table->string('action', 16)->default('replace');
            $table->string('replacement', 60)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('forum_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('type', 32);
            $table->foreignId('thread_id')->nullable()->constrained('forum_threads')->cascadeOnDelete();
            $table->unsignedBigInteger('post_id')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'read_at']);
        });

        Schema::create('forum_credit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->integer('delta');
            $table->unsignedInteger('balance');
            $table->string('reason', 32);
            $table->string('source_key', 120)->unique();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'reason', 'created_at']);
            $table->index('order_id');
        });

        Schema::create('forum_exp_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->integer('delta');
            $table->string('reason', 32);
            $table->string('source_key', 120)->unique();
            $table->timestamps();
            $table->index(['customer_id', 'created_at']);
        });

        Schema::create('forum_poll_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('thread_id')->constrained('forum_threads')->cascadeOnDelete();
            $table->string('label', 80);
            $table->unsignedInteger('votes')->default(0);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('forum_poll_votes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('thread_id')->constrained('forum_threads')->cascadeOnDelete();
            $table->foreignId('option_id')->constrained('forum_poll_options')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['thread_id', 'customer_id']);
        });
    }

    public function down(): void
    {
        foreach ([
            'forum_poll_votes', 'forum_poll_options', 'forum_exp_logs', 'forum_credit_logs',
            'forum_notifications', 'forum_sensitive_words', 'forum_reports', 'forum_moderation_logs',
            'forum_moderators', 'forum_favorites', 'forum_likes', 'forum_posts', 'forum_threads',
            'forum_thread_types', 'forum_boards', 'forum_profiles', 'forum_groups', 'forum_settings',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
