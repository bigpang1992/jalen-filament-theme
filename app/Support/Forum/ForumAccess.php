<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumGroup;
use App\Models\Forum\ForumModerator;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumThreadPurchase;
use Illuminate\Validation\ValidationException;

final class ForumAccess
{
    public const VIEW = 'view';

    public const POST = 'post';

    public const REPLY = 'reply';

    public const UPLOAD = 'upload';

    public const MESSAGE = 'message';

    public const ATTACH = 'attach';

    public const RATE = 'rate';

    public static function canViewBoard(?ForumProfile $profile, ForumBoard $board): bool
    {
        if ($profile && self::isModerator($profile, $board)) {
            return true;
        }
        if ($profile?->isBanned()) {
            return false;
        }
        if (! $profile && ! ForumSettings::bool('guest_can_view')) {
            return false;
        }
        if ($profile && ! self::groupAllows($profile, self::VIEW)) {
            return false;
        }

        foreach (ForumBoards::chain($board) as $node) {
            if (! self::passesBoardRule($profile, $node)) {
                return false;
            }
        }

        return true;
    }

    /** @return list<int> */
    public static function visibleBoardIds(?ForumProfile $profile): array
    {
        return ForumBoards::all()
            ->filter(fn (ForumBoard $board): bool => ! $board->isCategory() && self::canViewBoard($profile, $board))
            ->keys()
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public static function isModerator(?ForumProfile $profile, ForumBoard $board): bool
    {
        if (! $profile || $profile->isBanned()) {
            return false;
        }
        $moderated = self::moderatedBoardIds((int) $profile->customer_id);
        if ($moderated === []) {
            return false;
        }
        foreach (ForumBoards::chain($board) as $node) {
            if (in_array((int) $node->id, $moderated, true)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<int> 版主可管理的全部版块（含子版） */
    public static function managedBoardIds(ForumProfile $profile): array
    {
        if ($profile->isBanned()) {
            return [];
        }
        $ids = [];
        foreach (self::moderatedBoardIds((int) $profile->customer_id) as $id) {
            $ids = [...$ids, ...ForumBoards::descendantIds($id)];
        }

        return array_values(array_unique($ids));
    }

    public static function canOpenThread(?ForumProfile $profile, ForumThread $thread): bool
    {
        $board = ForumBoards::find((int) $thread->board_id);
        if (! $board || $thread->status === ForumThread::DELETED || ! self::canViewBoard($profile, $board)) {
            return false;
        }
        if ($thread->isPublished()) {
            return true;
        }

        return $profile !== null
            && ($thread->isOwnedBy((int) $profile->customer_id) || self::isModerator($profile, $board));
    }

    public static function canReadBody(?ForumProfile $profile, ForumThread $thread): bool
    {
        if (! self::meetsReadExp($profile, $thread)) {
            return false;
        }
        if (! $thread->isPaid()) {
            return true;
        }
        if (! $profile) {
            return false;
        }
        $customerId = (int) $profile->customer_id;
        if ($thread->isOwnedBy($customerId)) {
            return true;
        }
        $board = ForumBoards::find((int) $thread->board_id);
        if ($board && self::isModerator($profile, $board)) {
            return true;
        }
        if (ForumMemberships::activePlan($customerId)?->free_paid_threads) {
            return true;
        }

        return self::hasPurchased((int) $thread->id, $customerId);
    }

    public static function meetsReadExp(?ForumProfile $profile, ForumThread $thread): bool
    {
        $required = (int) $thread->read_exp;
        if ($required <= 0) {
            return true;
        }
        if (! $profile) {
            return false;
        }
        if ((int) $profile->exp >= $required || $thread->isOwnedBy((int) $profile->customer_id)) {
            return true;
        }
        $board = ForumBoards::find((int) $thread->board_id);
        if ($board !== null && self::isModerator($profile, $board)) {
            return true;
        }

        return $thread->isPaid() && self::hasPurchased((int) $thread->id, (int) $profile->customer_id);
    }

    private static function hasPurchased(int $threadId, int $customerId): bool
    {
        return ForumThreadPurchase::query()
            ->where('thread_id', $threadId)
            ->where('customer_id', $customerId)
            ->whereNull('revoked_at')
            ->exists();
    }

    /** 回复可见内容：作者、版主和已在本帖回复过的会员可以查看。 */
    public static function canSeeHidden(?ForumProfile $profile, ForumThread $thread): bool
    {
        if (! $profile || ! self::canReadBody($profile, $thread)) {
            return false;
        }
        $customerId = (int) $profile->customer_id;
        if ($thread->isOwnedBy($customerId)) {
            return true;
        }
        $board = ForumBoards::find((int) $thread->board_id);
        if ($board && self::isModerator($profile, $board)) {
            return true;
        }
        $threadId = (int) $thread->id;

        return once(fn (): bool => ForumPost::query()
            ->published()
            ->where('thread_id', $threadId)
            ->where('customer_id', $customerId)
            ->where('is_first', false)
            ->exists());
    }

    public static function groupAllows(ForumProfile $profile, string $ability): bool
    {
        $group = ForumProfiles::effectiveGroup($profile);
        if (! $group instanceof ForumGroup) {
            return true;
        }
        $value = $group->getAttribute('can_'.$ability);

        return $value === null || (bool) $value;
    }

    public static function can(ForumProfile $profile, string $ability): bool
    {
        return $profile->effectiveStatus() === ForumProfile::ACTIVE && self::groupAllows($profile, $ability);
    }

    public static function authorize(ForumProfile $profile, string $ability, ?ForumBoard $board = null): void
    {
        if ($profile->isBanned()) {
            self::deny('banned');
        }
        if ($profile->isMuted()) {
            self::deny('muted');
        }
        if (! self::groupAllows($profile, $ability)) {
            self::deny('no_permission');
        }
        if ($board && ! self::canViewBoard($profile, $board)) {
            self::deny('no_permission');
        }
        if ($ability === self::POST && $board?->isCategory()) {
            self::deny('category_no_post');
        }
        if (in_array($ability, [self::POST, self::REPLY], true)) {
            self::assertDailyLimit($profile, $ability);
        }
    }

    public static function deny(string $key): never
    {
        throw ValidationException::withMessages(['forum' => __('front.forum.error_'.$key)]);
    }

    /** 扩展模块使用完整语言键报错。 @param  array<string, string|int>  $replace */
    public static function fail(string $langKey, array $replace = []): never
    {
        throw ValidationException::withMessages(['forum' => __($langKey, $replace)]);
    }

    /** 在事务内锁住作者资料后复核每日上限，防止并发发帖突破限制。 */
    public static function lockForPosting(ForumProfile $profile, string $ability): void
    {
        $locked = ForumProfile::query()->with('group')->whereKey($profile->id)->lockForUpdate()->first() ?? self::deny('no_permission');
        self::authorize($locked, $ability);
    }

    private static function assertDailyLimit(ForumProfile $profile, string $ability): void
    {
        $group = ForumProfiles::effectiveGroup($profile);
        if (! $group) {
            return;
        }
        $isThread = $ability === self::POST;
        $limit = $isThread ? (int) $group->daily_thread_limit : (int) $group->daily_reply_limit;
        if ($limit <= 0) {
            return;
        }
        $used = ForumPost::query()
            ->where('customer_id', $profile->customer_id)
            ->where('is_first', $isThread)
            ->where('created_at', '>=', now()->startOfDay())
            ->count();
        if ($used >= $limit) {
            self::deny('daily_limit');
        }
    }

    private static function passesBoardRule(?ForumProfile $profile, ForumBoard $board): bool
    {
        if (! $board->is_visible) {
            return false;
        }

        return match ($board->access_mode ?: ForumBoard::ACCESS_PUBLIC) {
            ForumBoard::ACCESS_PUBLIC => true,
            ForumBoard::ACCESS_MEMBER => $profile !== null,
            ForumBoard::ACCESS_LEVEL => $profile !== null && (int) $profile->exp >= (int) $board->min_exp,
            ForumBoard::ACCESS_GROUP => $profile !== null && self::inGroup($profile, (int) $board->required_group_id),
            default => false,
        };
    }

    private static function inGroup(ForumProfile $profile, int $groupId): bool
    {
        // 限定的用户组被删除后保持关闭，避免受限版块意外公开。
        if ($groupId === 0) {
            return false;
        }

        return (int) $profile->group_id === $groupId
            || (int) ForumProfiles::effectiveGroup($profile)?->id === $groupId;
    }

    /** @return list<int> */
    private static function moderatedBoardIds(int $customerId): array
    {
        return once(fn (): array => ForumModerator::query()
            ->where('customer_id', $customerId)
            ->pluck('board_id')
            ->map(fn ($id): int => (int) $id)
            ->all());
    }
}
