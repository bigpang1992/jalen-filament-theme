<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumCreditLog;
use App\Models\Forum\ForumExpLog;
use Illuminate\Database\Eloquent\Builder;

/**
 * 同一奖励来源的扣回与补回交替进行。每轮使用独立的 source_key，
 * 补回只返还上一轮实际扣掉的数量，再次扣回也只扣上一轮补回的数量。
 */
final class ForumRewardCycle
{
    /**
     * @param  Builder<ForumCreditLog>|Builder<ForumExpLog>  $logs
     * @return array{0: int, 1: string, 2: string}|null
     */
    public static function next(Builder $logs, int $customerId, string $key, int $awarded, bool $restore): ?array
    {
        $rows = $logs
            ->where('customer_id', $customerId)
            ->whereIn('reason', [ForumRewards::CLAWBACK, ForumRewards::RESTORE])
            ->where(function (Builder $query) use ($key): void {
                foreach ([ForumRewards::CLAWBACK, ForumRewards::RESTORE] as $reason) {
                    $base = $reason.':'.$key;
                    $query->orWhere('source_key', $base)->orWhere('source_key', 'like', $base.':%');
                }
            })
            ->lockForUpdate()
            ->get(['reason', 'delta', 'source_key']);

        $taken = $rows->where('reason', ForumRewards::CLAWBACK);
        $given = $rows->where('reason', ForumRewards::RESTORE);
        $clawed = $taken->count() > $given->count();
        if ($restore !== $clawed) {
            return null;
        }

        if ($restore) {
            $round = $given->count();
            $last = $rows->firstWhere('source_key', self::key(ForumRewards::CLAWBACK, $key, $round));

            return $last ? [abs((int) $last->delta), ForumRewards::RESTORE, self::key(ForumRewards::RESTORE, $key, $round)] : null;
        }

        $round = $taken->count();
        $amount = $round === 0
            ? $awarded
            : (int) $rows->firstWhere('source_key', self::key(ForumRewards::RESTORE, $key, $round - 1))?->delta;

        return [-1 * max(0, $amount), ForumRewards::CLAWBACK, self::key(ForumRewards::CLAWBACK, $key, $round)];
    }

    private static function key(string $reason, string $key, int $round): string
    {
        return $reason.':'.$key.($round > 0 ? ':'.$round : '');
    }
}
