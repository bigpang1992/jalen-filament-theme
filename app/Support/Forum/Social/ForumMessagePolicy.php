<?php

declare(strict_types=1);

namespace App\Support\Forum\Social;

use App\Enums\Forum\ForumPmPolicy;
use App\Models\Forum\ForumConversation;
use App\Models\Forum\ForumMessage;
use App\Models\Forum\ForumProfile;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumSettings;
use Illuminate\Validation\ValidationException;

final class ForumMessagePolicy
{
    public static function enabled(): bool
    {
        return ForumSettings::bool('pm_enabled');
    }

    public static function canSend(ForumProfile $sender): bool
    {
        return ForumSettings::bool('pm_enabled')
            && (int) $sender->exp >= ForumSettings::int('pm_min_exp')
            && ForumAccess::can($sender, ForumAccess::MESSAGE);
    }

    /** 帖子列表复用的入口开关，同一请求内只计算一次。 */
    public static function showsEntry(ForumProfile $sender): bool
    {
        $id = (int) $sender->customer_id;

        return once(fn (): bool => $id > 0 && self::canSend($sender));
    }

    public static function authorize(ForumProfile $sender, ForumProfile $recipient): void
    {
        if (! self::enabled()) {
            ForumAccess::fail('forum_social.error_pm_disabled');
        }
        ForumAccess::authorize($sender, ForumAccess::MESSAGE);
        $minExp = ForumSettings::int('pm_min_exp');
        if ((int) $sender->exp < $minExp) {
            ForumAccess::fail('forum_social.error_pm_min_exp', ['n' => $minExp]);
        }

        $senderId = (int) $sender->customer_id;
        $recipientId = (int) $recipient->customer_id;
        if ($senderId === $recipientId) {
            ForumAccess::fail('forum_social.error_self');
        }
        if ($recipient->isBanned()) {
            ForumAccess::fail('forum_social.error_unavailable');
        }
        if (ForumRelations::isBlockedEitherWay($senderId, $recipientId)) {
            ForumAccess::fail('forum_social.error_blocked');
        }
        self::assertRecipientPolicy($recipient, $senderId);
    }

    public static function denial(ForumProfile $sender, ForumProfile $recipient): ?string
    {
        try {
            self::authorize($sender, $recipient);
        } catch (ValidationException $e) {
            return $e->getMessage();
        }

        return null;
    }

    public static function assertDailyLimit(int $senderId): void
    {
        $limit = ForumSettings::int('pm_daily_limit');
        if ($limit <= 0) {
            return;
        }
        $used = ForumMessage::query()
            ->where('sender_id', $senderId)
            ->where('created_at', '>=', now()->startOfDay())
            ->count();
        if ($used >= $limit) {
            ForumAccess::fail('forum_social.error_pm_daily_limit', ['n' => $limit]);
        }
    }

    /** 对方在本会话中从未发过消息时，限制单方面发送的条数。 */
    public static function assertStrangerLimit(ForumConversation $conversation, int $senderId, int $recipientId): void
    {
        $limit = ForumSettings::int('pm_stranger_limit');
        if ($limit <= 0) {
            return;
        }
        $counts = ForumMessage::query()
            ->where('conversation_id', $conversation->id)
            ->groupBy('sender_id')
            ->selectRaw('sender_id, COUNT(*) as total')
            ->pluck('total', 'sender_id');
        if ((int) ($counts[$recipientId] ?? 0) > 0) {
            return;
        }
        if ((int) ($counts[$senderId] ?? 0) >= $limit) {
            ForumAccess::fail('forum_social.error_pm_stranger_limit', ['n' => $limit]);
        }
    }

    private static function assertRecipientPolicy(ForumProfile $recipient, int $senderId): void
    {
        $allowed = match (ForumPmPolicy::fromStored($recipient->pm_policy)) {
            ForumPmPolicy::All => true,
            ForumPmPolicy::Following => ForumFollows::isFollowing((int) $recipient->customer_id, $senderId),
            ForumPmPolicy::None => false,
        };
        if (! $allowed) {
            ForumAccess::fail('forum_social.error_pm_refused');
        }
    }
}
