<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Enums\Forum\ForumNoticeType;
use App\Models\Forum\ForumBlock;
use App\Models\Forum\ForumNotification;
use App\Models\Forum\ForumProfile;

/** 通知只记录类型与关联对象，不复制正文，避免付费内容外泄。 */
final class ForumNotifier
{
    public const REPLY = ForumNoticeType::Reply->value;

    public const QUOTE = ForumNoticeType::Quote->value;

    public const LIKE = ForumNoticeType::Like->value;

    public const APPROVED = ForumNoticeType::Approved->value;

    public const REJECTED = ForumNoticeType::Rejected->value;

    public const DIGEST = ForumNoticeType::Digest->value;

    public const MODERATED = ForumNoticeType::Moderated->value;

    public const PURCHASED = ForumNoticeType::Purchased->value;

    public const MENTION = ForumNoticeType::Mention->value;

    public const FOLLOW = ForumNoticeType::Follow->value;

    public const RATED = ForumNoticeType::Rated->value;

    public const BOUNTY = ForumNoticeType::Bounty->value;

    public const MEDAL = ForumNoticeType::Medal->value;

    public const ATTACHMENT = ForumNoticeType::Attachment->value;

    public const MEMBERSHIP_EXPIRING = ForumNoticeType::MembershipExpiring->value;

    public const DELIVERY_FAILED = ForumNoticeType::DeliveryFailed->value;

    public static function send(int $customerId, string $type, ?int $actorId, ?int $threadId, ?int $postId = null): void
    {
        self::sendMany([$customerId], $type, $actorId, $threadId, $postId);
    }

    /** @param  list<int>  $customerIds */
    public static function sendMany(array $customerIds, string $type, ?int $actorId, ?int $threadId, ?int $postId = null): void
    {
        $notice = ForumNoticeType::from($type);
        $ids = array_values(array_diff(array_unique(array_map('intval', $customerIds)), [$actorId ?? 0, 0]));
        if ($ids !== [] && $notice->isOptional()) {
            $ids = self::accepting($ids, $notice, $actorId);
        }
        if ($ids === []) {
            return;
        }

        $now = now();
        ForumNotification::query()->insert(array_map(fn (int $id): array => [
            'customer_id' => $id,
            'actor_id' => $actorId,
            'type' => $notice->value,
            'thread_id' => $threadId,
            'post_id' => $postId,
            'created_at' => $now,
            'updated_at' => $now,
        ], $ids));
    }

    public static function unreadCount(int $customerId): int
    {
        return once(fn (): int => ForumNotification::query()
            ->where('customer_id', $customerId)
            ->whereNull('read_at')
            ->count());
    }

    public static function markAllRead(int $customerId): void
    {
        ForumNotification::query()
            ->where('customer_id', $customerId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    private static function accepting(array $ids, ForumNoticeType $notice, ?int $actorId): array
    {
        $blocked = $actorId === null ? [] : ForumBlock::query()
            ->where('blocked_id', $actorId)
            ->whereIn('customer_id', $ids)
            ->pluck('customer_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $muted = ForumProfile::query()
            ->whereIn('customer_id', $ids)
            ->whereNotNull('muted_notifications')
            ->get(['id', 'customer_id', 'muted_notifications'])
            ->filter(fn (ForumProfile $profile): bool => in_array($notice->value, (array) $profile->muted_notifications, true))
            ->map(fn (ForumProfile $profile): int => (int) $profile->customer_id)
            ->all();

        return array_values(array_diff($ids, $blocked, $muted));
    }
}
