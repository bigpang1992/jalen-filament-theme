<?php

declare(strict_types=1);

namespace App\Support\Forum\Social;

use App\Events\ForumMessageSent;
use App\Models\Forum\ForumConversation;
use App\Models\Forum\ForumConversationMember;
use App\Models\Forum\ForumMessage;
use App\Models\Forum\ForumProfile;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumFilter;
use App\Support\MarketRegion;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ForumMessaging
{
    public const MAX_LENGTH = 1000;

    private const DUPLICATE_SECONDS = 10;

    public static function send(ForumProfile $sender, int $recipientId, string $body): ForumMessage
    {
        $recipient = ForumSocialMembers::target($sender, $recipientId);
        ForumMessagePolicy::authorize($sender, $recipient);
        $text = self::clean($body);
        $senderId = (int) $sender->customer_id;

        return DB::transaction(function () use ($senderId, $recipientId, $text): ForumMessage {
            [$sender, $recipient] = ForumSocialMembers::lockPair($senderId, $recipientId);
            ForumMessagePolicy::authorize($sender, $recipient);
            ForumMessagePolicy::assertDailyLimit($senderId);

            $conversation = self::lockConversation($senderId, $recipientId);
            ForumMessagePolicy::assertStrangerLimit($conversation, $senderId, $recipientId);
            self::assertNotDuplicate($conversation, $senderId, $text);

            $message = ForumMessage::query()->create([
                'conversation_id' => $conversation->id,
                'sender_id' => $senderId,
                'body' => $text,
            ]);
            self::deliver($conversation, $message, $recipientId);

            return $message;
        });
    }

    private static function clean(string $body): string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $body));
        $text = trim(preg_replace('/[^\P{Cc}\n\t]/u', '', $text) ?? '');
        if ($text === '') {
            ForumAccess::fail('forum_social.error_pm_empty');
        }
        if (mb_strlen($text) > self::MAX_LENGTH) {
            ForumAccess::fail('forum_social.error_pm_too_long', ['n' => self::MAX_LENGTH]);
        }

        $filtered = ForumFilter::apply($text);
        // 私信没有审核队列，命中待审敏感词时直接拒发。
        if ($filtered['review']) {
            ForumAccess::deny('sensitive');
        }
        $clean = trim(mb_substr($filtered['text'], 0, self::MAX_LENGTH));

        return $clean !== '' ? $clean : ForumAccess::fail('forum_social.error_pm_empty');
    }

    private static function lockConversation(int $a, int $b): ForumConversation
    {
        $existing = ForumConversation::query()->between($a, $b)->lockForUpdate()->first();
        if ($existing) {
            return $existing;
        }

        try {
            return DB::transaction(fn (): ForumConversation => self::createConversation($a, $b));
        } catch (UniqueConstraintViolationException) {
            return ForumConversation::query()->between($a, $b)->lockForUpdate()->firstOrFail();
        }
    }

    private static function createConversation(int $a, int $b): ForumConversation
    {
        $conversation = ForumConversation::query()->create(['user_low_id' => min($a, $b), 'user_high_id' => max($a, $b)]);
        $now = now();
        ForumConversationMember::query()->insert(array_map(fn (array $pair): array => [
            'conversation_id' => $conversation->id,
            'customer_id' => $pair[0],
            'peer_id' => $pair[1],
            'created_at' => $now,
            'updated_at' => $now,
        ], [[$a, $b], [$b, $a]]));

        return $conversation;
    }

    private static function assertNotDuplicate(ForumConversation $conversation, int $senderId, string $text): void
    {
        if (! $conversation->last_message_id) {
            return;
        }
        $last = ForumMessage::query()->find($conversation->last_message_id);
        if ($last && $last->sender_id === $senderId && $last->body === $text
            && $last->created_at?->gt(now()->subSeconds(self::DUPLICATE_SECONDS))) {
            ForumAccess::fail('forum_social.error_pm_duplicate');
        }
    }

    private static function deliver(ForumConversation $conversation, ForumMessage $message, int $recipientId): void
    {
        $at = $message->created_at;
        $conversation->forceFill(['last_message_id' => $message->id, 'last_message_at' => $at])->save();

        ForumConversationMember::query()
            ->where('conversation_id', $conversation->id)
            ->where('customer_id', $message->sender_id)
            ->update(['is_hidden' => false, 'last_message_at' => $at]);

        ForumConversationMember::query()
            ->where('conversation_id', $conversation->id)
            ->where('customer_id', $recipientId)
            ->increment('unread_count', 1, ['is_hidden' => false, 'last_message_at' => $at]);

        if (MarketRegion::isRealtimeEnabled()) {
            DB::afterCommit(static function () use ($message, $recipientId): void {
                try {
                    event(ForumMessageSent::fromMessage($message, $recipientId));
                } catch (Throwable $e) {
                    report($e);
                }
            });
        }
    }
}
