<?php

declare(strict_types=1);

namespace App\Support\Forum\Social;

use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;

/** 社交扩展的接入点。 */
final class ForumSocialHooks
{
    /** 帖子发布（含审核通过）后调用，处于事务内。 */
    public static function published(ForumThread $thread, ForumPost $post): void
    {
        ForumMentions::notify($thread, $post);
    }

    /** 已发布帖子被编辑后调用，处于事务内。 */
    public static function edited(ForumThread $thread, ForumPost $post): void
    {
        ForumMentions::notify($thread, $post);
    }

    /** 每个论坛请求调用一次，记录在线状态。 */
    public static function touch(ForumProfile $profile): void
    {
        ForumPresence::touch($profile);
    }

    public static function unreadMessages(int $customerId): int
    {
        return ForumInbox::unreadCount($customerId);
    }

    /** @return array<string, mixed> */
    public static function userData(ForumProfile $user, ?ForumProfile $viewer): array
    {
        $state = ForumRelationList::state($user, $viewer);
        $canMessage = $viewer !== null
            && ! $state['is_self']
            && ! $state['blocked']
            && ! $state['blocked_by']
            && ForumMessagePolicy::canSend($viewer);

        return [...$state, 'can_message' => $canMessage, 'online' => ForumPresence::isOnline($user)];
    }
}
