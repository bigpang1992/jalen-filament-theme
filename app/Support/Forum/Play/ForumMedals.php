<?php

declare(strict_types=1);

namespace App\Support\Forum\Play;

use App\Enums\Forum\ForumMedalCondition;
use App\Models\Forum\ForumMedal;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumUserMedal;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumNotifier;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\Play\Medals\MedalConditions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class ForumMedals
{
    public static function isEnabled(): bool
    {
        return ForumSettings::bool('medals_enabled');
    }

    public static function evaluate(int $customerId): void
    {
        if (! self::isEnabled()) {
            return;
        }

        // 已收回的记录同样排除，避免管理员收回后又被自动授予。
        $pending = ForumMedal::query()
            ->active()
            ->whereIn('condition', ForumMedalCondition::automatic())
            ->where('threshold', '>', 0)
            ->whereNotIn('id', ForumUserMedal::query()->select('medal_id')->where('customer_id', $customerId))
            ->get(['id', 'condition', 'threshold']);
        if ($pending->isEmpty()) {
            return;
        }

        $profile = ForumProfile::query()->where('customer_id', $customerId)->first();
        if (! $profile || $profile->isBanned()) {
            return;
        }
        $values = MedalConditions::measureAll($profile, $pending);
        $earned = $pending->filter(fn (ForumMedal $medal): bool => ($values[$medal->condition] ?? 0) >= (int) $medal->threshold);
        if ($earned->isEmpty()) {
            return;
        }

        $now = now();
        $rows = $earned->map(fn (ForumMedal $medal): array => [
            'medal_id' => $medal->id,
            'customer_id' => $customerId,
            'created_at' => $now,
            'updated_at' => $now,
        ])->values()->all();

        DB::transaction(function () use ($rows, $customerId): void {
            if (ForumUserMedal::query()->insertOrIgnore($rows) > 0) {
                ForumNotifier::send($customerId, ForumNotifier::MEDAL, null, null);
            }
        });
    }

    public static function grant(int $medalId, int $customerId, ?int $adminId, ?string $note = null): ForumUserMedal
    {
        if (! ForumMedal::query()->active()->whereKey($medalId)->exists()
            || ! ForumProfile::query()->where('customer_id', $customerId)->exists()) {
            ForumAccess::deny('not_found');
        }
        $note = $note !== null && trim($note) !== '' ? mb_substr(trim($note), 0, 255) : null;

        return DB::transaction(function () use ($medalId, $customerId, $adminId, $note): ForumUserMedal {
            $key = ['medal_id' => $medalId, 'customer_id' => $customerId];
            $values = ['admin_id' => $adminId, 'note' => $note, 'revoked_at' => null];
            $now = now();
            $changed = ForumUserMedal::query()->insertOrIgnore([...$key, ...$values, 'created_at' => $now, 'updated_at' => $now]);
            if ($changed === 0) {
                $changed = ForumUserMedal::query()->where($key)->whereNotNull('revoked_at')->update([...$values, 'created_at' => $now]);
            }
            if ($changed === 0) {
                ForumAccess::fail('forum_play.error_medal_owned');
            }
            ForumNotifier::send($customerId, ForumNotifier::MEDAL, null, null);

            return ForumUserMedal::query()->where($key)->firstOrFail();
        });
    }

    public static function revoke(ForumUserMedal $holding, ?int $adminId): void
    {
        $changed = ForumUserMedal::query()->whereKey($holding->id)->held()->update(['revoked_at' => now(), 'admin_id' => $adminId]);
        if ($changed === 0) {
            ForumAccess::fail('forum_play.error_medal_revoked');
        }
    }

    /**
     * @param  list<int>  $customerIds
     * @return array<int, Collection<int, ForumMedal>>
     */
    public static function forUsers(array $customerIds): array
    {
        if ($customerIds === [] || ! self::isEnabled()) {
            return [];
        }
        $holdings = ForumUserMedal::query()
            ->held()
            ->whereIn('customer_id', $customerIds)
            ->whereHas('medal', fn (Builder $query) => $query->where('is_active', true))
            ->with('medal')
            ->get(['id', 'medal_id', 'customer_id']);

        $out = [];
        foreach ($holdings->groupBy('customer_id') as $customerId => $rows) {
            $out[(int) $customerId] = (new Collection($rows->map(fn (ForumUserMedal $row): ForumMedal => $row->medal)->all()))
                ->sortBy([['sort', 'asc'], ['id', 'asc']])
                ->values();
        }

        return $out;
    }
}
