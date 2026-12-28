<?php

declare(strict_types=1);

namespace App\Support\Forum\Social;

use App\Models\Forum\ForumProfile;
use App\Support\Forum\ForumSettings;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

final class ForumPresence
{
    private const THROTTLE_SECONDS = 120;

    private const SIDEBAR_LIMIT = 12;

    public static function touch(ForumProfile $profile): void
    {
        if ($profile->isBanned()) {
            return;
        }
        $now = now();
        // 节流间隔不超过在线窗口的一半，避免活跃会员被误判离线。
        $interval = min(self::THROTTLE_SECONDS, intdiv(ForumSettings::int('online_minutes') * 60, 2));
        $cutoff = $now->copy()->subSeconds($interval);
        if ($profile->last_active_at !== null && $profile->last_active_at->gt($cutoff)) {
            return;
        }

        ForumProfile::query()
            ->whereKey($profile->id)
            ->where(fn (Builder $q) => $q->whereNull('last_active_at')->orWhere('last_active_at', '<=', $cutoff))
            ->toBase()
            ->update(['last_active_at' => $now]);

        $profile->setAttribute('last_active_at', $now);
        $profile->syncOriginalAttribute('last_active_at');
    }

    /** @return LengthAwarePaginator<int, ForumProfile> */
    public static function paginate(): LengthAwarePaginator
    {
        return self::query()->paginate(48);
    }

    /** @return array{members: Collection<int, ForumProfile>, total: int} */
    public static function sidebar(): array
    {
        return once(function (): array {
            $members = self::query()->without('group')->limit(self::SIDEBAR_LIMIT)->get();
            $total = $members->count() < self::SIDEBAR_LIMIT ? $members->count() : self::query()->count();

            return ['members' => $members, 'total' => $total];
        });
    }

    public static function isOnline(ForumProfile $profile): bool
    {
        return ! $profile->isBanned() && $profile->last_active_at !== null && $profile->last_active_at->gte(self::since());
    }

    /** @return Builder<ForumProfile> */
    private static function query(): Builder
    {
        return ForumSocialMembers::publicListing()
            ->where('last_active_at', '>=', self::since())
            ->orderByDesc('last_active_at')
            ->orderByDesc('id');
    }

    private static function since(): Carbon
    {
        return now()->subMinutes(ForumSettings::int('online_minutes'));
    }
}
