<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forum_profiles', function (Blueprint $table): void {
            $table->timestamp('last_active_at')->nullable()->index();
            $table->json('muted_notifications')->nullable();
            $table->string('pm_policy', 16)->default('all');
            $table->unsignedInteger('follower_count')->default(0);
            $table->unsignedInteger('following_count')->default(0);
            $table->index('exp');
            $table->index('credit');
            $table->index('thread_count');
            $table->index('reply_count');
            $table->index('follower_count');
        });

        Schema::table('forum_notifications', function (Blueprint $table): void {
            $table->index(['customer_id', 'created_at']);
            $table->index(['customer_id', 'type', 'actor_id'], 'forum_notifications_actor');
        });

        Schema::table('forum_groups', function (Blueprint $table): void {
            $table->boolean('can_message')->default(true);
            $table->boolean('can_attach')->default(true);
            $table->boolean('can_rate')->default(true);
        });

        Schema::create('forum_follows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('follower_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('followee_id')->constrained('customers')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['follower_id', 'followee_id']);
            $table->index(['followee_id', 'created_at']);
            $table->index(['follower_id', 'created_at']);
        });

        Schema::create('forum_blocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('blocked_id')->constrained('customers')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['customer_id', 'blocked_id']);
            $table->index(['customer_id', 'created_at']);
        });

        Schema::create('forum_conversations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_low_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('user_high_id')->constrained('customers')->cascadeOnDelete();
            $table->unsignedBigInteger('last_message_id')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            $table->unique(['user_low_id', 'user_high_id']);
        });

        Schema::create('forum_conversation_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained('forum_conversations')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('peer_id')->constrained('customers')->cascadeOnDelete();
            $table->unsignedInteger('unread_count')->default(0);
            $table->unsignedBigInteger('cleared_before_id')->default(0);
            $table->boolean('is_hidden')->default(false);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            $table->unique(['conversation_id', 'customer_id']);
            $table->index(['customer_id', 'is_hidden', 'last_message_at'], 'forum_conv_members_inbox');
            $table->index(['customer_id', 'unread_count'], 'forum_conv_members_unread');
            $table->unique(['customer_id', 'peer_id'], 'forum_conv_members_pair');
        });

        Schema::create('forum_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained('forum_conversations')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('customers')->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
            $table->index(['conversation_id', 'id']);
            $table->index(['conversation_id', 'sender_id']);
            $table->index(['sender_id', 'created_at']);
        });

        Schema::create('forum_message_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('message_id')->constrained('forum_messages')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('reason', 255);
            $table->string('status', 16)->default('pending');
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->unique(['message_id', 'customer_id']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('forum_mentions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained('forum_posts')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->unique(['post_id', 'customer_id']);
        });
    }

    public function down(): void
    {
        foreach (['forum_mentions', 'forum_message_reports', 'forum_messages', 'forum_conversation_members', 'forum_conversations', 'forum_blocks', 'forum_follows'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('forum_groups', fn (Blueprint $table) => $table->dropColumn(['can_message', 'can_attach', 'can_rate']));
        Schema::table('forum_notifications', function (Blueprint $table): void {
            $table->dropIndex(['customer_id', 'created_at']);
            $table->dropIndex('forum_notifications_actor');
        });
        Schema::table('forum_profiles', function (Blueprint $table): void {
            foreach (['last_active_at', 'exp', 'credit', 'thread_count', 'reply_count', 'follower_count'] as $column) {
                $table->dropIndex([$column]);
            }
            $table->dropColumn(['last_active_at', 'muted_notifications', 'pm_policy', 'follower_count', 'following_count']);
        });
    }
};
