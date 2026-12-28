<?php

declare(strict_types=1);

namespace App\Support\Forum\Social;

use App\Models\Forum\ForumConversation;
use App\Models\Forum\ForumConversationMember;
use App\Models\Forum\ForumMessage;
use App\Models\Forum\ForumMessageReport;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class ForumInbox
{
    /** @return LengthAwarePaginator<int, ForumConversationMember> */
    public static function conversations(int $customerId): LengthAwarePaginator
    {
        return ForumConversationMember::query()
            ->where('customer_id', $customerId)
            ->where('is_hidden', false)
            ->whereNotNull('last_message_at')
            ->with([
                'peer' => fn ($q) => $q->select(ForumSocialMembers::PUBLIC_COLUMNS),
                'conversation.lastMessage',
            ])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate(20);
    }

    public static function membership(int $customerId, int $peerId): ?ForumConversationMember
    {
        return ForumConversationMember::query()
            ->where('customer_id', $customerId)
            ->where('peer_id', $peerId)
            ->first();
    }

    /** @return LengthAwarePaginator<int, ForumMessage> */
    public static function messages(ForumConversationMember $member): LengthAwarePaginator
    {
        return ForumMessage::query()
            ->where('conversation_id', $member->conversation_id)
            ->where('id', '>', $member->cleared_before_id)
            ->orderByDesc('id')
            ->paginate(30);
    }

    /**
     * @param  list<int>  $messageIds
     * @return list<int>
     */
    public static function reportedAmong(int $customerId, array $messageIds): array
    {
        if ($messageIds === []) {
            return [];
        }

        return ForumMessageReport::query()
            ->where('customer_id', $customerId)
            ->whereIn('message_id', $messageIds)
            ->pluck('message_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public static function unreadCount(int $customerId): int
    {
        return (int) ForumConversationMember::query()
            ->where('customer_id', $customerId)
            ->where('unread_count', '>', 0)
            ->sum('unread_count');
    }

    public static function markRead(ForumConversationMember $member): void
    {
        if ($member->unread_count <= 0) {
            return;
        }
        self::settle($member, fn (ForumConversation $conversation): array => []);
    }

    public static function hide(ForumConversationMember $member): void
    {
        self::settle($member, fn (ForumConversation $conversation): array => ['is_hidden' => true]);
    }

    public static function clear(ForumConversationMember $member): void
    {
        self::settle($member, fn (ForumConversation $conversation): array => [
            'cleared_before_id' => (int) $conversation->last_message_id,
        ]);
    }

    /** @param  callable(ForumConversation): array<string, mixed>  $changes */
    private static function settle(ForumConversationMember $member, callable $changes): void
    {
        DB::transaction(function () use ($member, $changes): void {
            $conversation = ForumConversation::query()->lockForUpdate()->find($member->conversation_id);
            if (! $conversation) {
                return;
            }
            ForumMessage::query()
                ->where('conversation_id', $conversation->id)
                ->where('sender_id', $member->peer_id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            $values = ['unread_count' => 0, ...$changes($conversation)];
            ForumConversationMember::query()->whereKey($member->id)->update($values);
            $member->forceFill($values)->syncOriginal();
        });
    }
}
