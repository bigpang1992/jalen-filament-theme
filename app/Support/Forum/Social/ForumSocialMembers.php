<?php

declare(strict_types=1);

namespace App\Support\Forum\Social;

use App\Models\Forum\ForumProfile;
use App\Models\Shop\Customer;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class ForumSocialMembers
{
    /** 公开展示会员时只读取这些列，不关联 customers 表。 */
    public const PUBLIC_COLUMNS = [
        'id', 'customer_id', 'username', 'signature', 'group_id', 'status', 'status_until',
        'exp', 'credit', 'thread_count', 'reply_count', 'follower_count', 'following_count', 'last_active_at',
    ];

    public static function find(int $customerId): ?ForumProfile
    {
        $customer = Customer::query()
            ->whereKey($customerId)
            ->whereNotNull('password')
            ->where('password', '!=', '')
            ->first(['id', 'name']);
        if (! $customer) {
            return null;
        }

        return ForumProfiles::for($customer);
    }

    public static function target(ForumProfile $actor, int $customerId): ForumProfile
    {
        if ((int) $actor->customer_id === $customerId) {
            ForumAccess::fail('forum_social.error_self');
        }

        return self::find($customerId) ?? ForumAccess::fail('forum_social.error_not_member');
    }

    /**
     * 按固定顺序锁定双方资料行，串行化同一对会员之间的关注、拉黑和私信。
     *
     * @return array{0: ForumProfile, 1: ForumProfile}
     */
    public static function lockPair(int $actorId, int $targetId): array
    {
        $rows = ForumProfile::query()
            ->whereIn('customer_id', [$actorId, $targetId])
            ->orderBy('customer_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('customer_id');

        $actor = $rows->get($actorId) ?? ForumAccess::fail('forum_social.error_not_member');
        $target = $rows->get($targetId) ?? ForumAccess::fail('forum_social.error_not_member');

        return [$actor, $target];
    }

    public static function assertNotBanned(ForumProfile $profile): void
    {
        if ($profile->isBanned()) {
            ForumAccess::deny('banned');
        }
    }

    /** @return Builder<ForumProfile> */
    public static function publicListing(): Builder
    {
        return self::excludeBanned(ForumProfile::query()->select(self::PUBLIC_COLUMNS)->with('group'));
    }

    /**
     * @param  Builder<ForumProfile>  $query
     * @return Builder<ForumProfile>
     */
    public static function excludeBanned(Builder $query): Builder
    {
        return $query->where(fn (Builder $inner) => $inner
            ->where('status', '!=', ForumProfile::BANNED)
            ->orWhere(fn (Builder $expired) => $expired->whereNotNull('status_until')->where('status_until', '<=', now())));
    }

    public static function canBrowse(?ForumProfile $viewer): bool
    {
        if (! $viewer) {
            return ForumSettings::bool('guest_can_view');
        }

        return ! $viewer->isBanned() && ForumAccess::groupAllows($viewer, ForumAccess::VIEW);
    }

    /**
     * @param  class-string<Model>  $model
     * @param  array<string, mixed>  $attributes
     */
    public static function insertOnce(string $model, array $attributes): bool
    {
        try {
            DB::transaction(fn () => $model::query()->create($attributes));

            return true;
        } catch (UniqueConstraintViolationException) {
            return false;
        }
    }
}
