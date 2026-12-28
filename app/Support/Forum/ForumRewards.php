<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumCreditLog;
use App\Models\Forum\ForumExpLog;
use App\Models\Forum\ForumProfile;
use App\Models\Shop\Customer;
use App\Support\Forum\Play\ForumMedals;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * 论坛积分与经验的独立账本。source_key 唯一，同一业务来源只记一次。
 */
final class ForumRewards
{
    public const THREAD = 'thread';

    public const REPLY = 'reply';

    public const CHECKIN = 'checkin';

    public const DIGEST = 'digest';

    public const ORDER = 'order';

    public const REDEEM = 'redeem';

    public const REFUND = 'refund';

    public const CLAWBACK = 'clawback';

    public const RESTORE = 'restore';

    public const ADJUST = 'adjust';

    public const RATE = 'rate';

    public const BOUNTY = 'bounty';

    public const ATTACHMENT = 'attachment';

    public const PROP = 'prop';

    private const EARNING = [self::THREAD, self::REPLY, self::CHECKIN, self::DIGEST];

    public static function award(int $customerId, string $reason, string $source): void
    {
        DB::transaction(function () use ($customerId, $reason, $source): void {
            $profile = self::lockProfile($customerId);
            if (! $profile) {
                return;
            }

            $key = $reason.':'.$source;
            $credit = self::cappedCredit($customerId, $reason);
            if ($credit > 0) {
                self::writeCredit($profile, $credit, $reason, $key);
            }

            $exp = ForumSettings::int('exp_'.$reason);
            if ($exp > 0) {
                self::writeExp($profile, $exp, $reason, $key);
            }
        });
    }

    public static function awardExp(int $customerId, int $delta, string $reason, string $source): void
    {
        if ($delta <= 0) {
            return;
        }
        DB::transaction(function () use ($customerId, $delta, $reason, $source): void {
            $profile = self::lockProfile($customerId);
            if ($profile) {
                self::writeExp($profile, $delta, $reason, $reason.':'.$source);
            }
        });
    }

    public static function clawback(string $reason, string $source): void
    {
        self::cycle($reason.':'.$source, false);
    }

    /** 补回最近一次扣回实际扣掉的积分和经验。 */
    public static function restore(string $reason, string $source): void
    {
        self::cycle($reason.':'.$source, true);
    }

    private static function cycle(string $key, bool $restore): void
    {
        DB::transaction(function () use ($key, $restore): void {
            $credit = ForumCreditLog::query()->where('source_key', $key)->first();
            $exp = ForumExpLog::query()->where('source_key', $key)->first();
            $customerId = (int) ($credit->customer_id ?? $exp->customer_id ?? 0);
            if ($customerId === 0) {
                return;
            }
            $profile = self::lockProfile($customerId);
            if (! $profile) {
                return;
            }
            if ($credit && $credit->delta > 0 && ($step = ForumRewardCycle::next(ForumCreditLog::query(), $customerId, $key, (int) $credit->delta, $restore))) {
                self::writeCredit($profile, $step[0], $step[1], $step[2], null, false);
            }
            if ($exp && $exp->delta > 0 && ($step = ForumRewardCycle::next(ForumExpLog::query(), $customerId, $key, (int) $exp->delta, $restore))) {
                self::writeExp($profile, max($step[0], -1 * (int) $profile->exp), $step[1], $step[2]);
            }
        });
    }

    public static function changeCredit(int $customerId, int $delta, string $reason, string $key, ?int $orderId = null, bool $strict = true): void
    {
        if ($delta === 0) {
            return;
        }
        DB::transaction(function () use ($customerId, $delta, $reason, $key, $orderId, $strict): void {
            $profile = self::lockProfile($customerId);
            if (! $profile) {
                throw ValidationException::withMessages(['forum_credits' => __('front.forum.credit_short')]);
            }
            self::writeCredit($profile, $delta, $reason, $key, $orderId, $strict);
        });
    }

    /**
     * 在两位会员之间转移积分。按会员 ID 顺序加锁避免死锁；同一 $key 只执行一次。
     * 返回 false 表示该来源已处理过。
     */
    public static function transfer(int $fromId, int $toId, int $amount, string $reason, string $key, ?int $received = null): bool
    {
        if ($amount <= 0 || $fromId === $toId) {
            return false;
        }
        $received = max(0, min($amount, $received ?? $amount));

        return DB::transaction(function () use ($fromId, $toId, $amount, $reason, $key, $received): bool {
            $profiles = [];
            $ids = [$fromId, $toId];
            sort($ids);
            foreach ($ids as $id) {
                $profiles[$id] = self::lockProfile($id) ?? throw ValidationException::withMessages(['forum_credits' => __('front.forum.credit_short')]);
            }
            if (ForumCreditLog::query()->where('source_key', $key.':out')->exists()) {
                return false;
            }
            self::writeCredit($profiles[$fromId], -$amount, $reason, $key.':out');
            if ($received > 0) {
                self::writeCredit($profiles[$toId], $received, $reason, $key.':in');
            }

            return true;
        });
    }

    public static function balance(int $customerId): int
    {
        return (int) ForumProfile::query()->where('customer_id', $customerId)->value('credit');
    }

    private static function cappedCredit(int $customerId, string $reason): int
    {
        $credit = ForumSettings::int('credit_'.$reason);
        $cap = ForumSettings::int('credit_daily_cap');
        if ($credit <= 0 || $cap <= 0) {
            return max(0, $credit);
        }

        $today = (int) ForumCreditLog::query()
            ->where('customer_id', $customerId)
            ->whereIn('reason', self::EARNING)
            ->where('created_at', '>=', now()->startOfDay())
            ->sum('delta');

        return max(0, min($credit, $cap - $today));
    }

    private static function lockProfile(int $customerId): ?ForumProfile
    {
        $profile = ForumProfile::query()->where('customer_id', $customerId)->lockForUpdate()->first();
        if ($profile) {
            return $profile;
        }

        $customer = Customer::query()->find($customerId);
        if (! $customer || ! $customer->isMember()) {
            return null;
        }
        ForumProfiles::for($customer);

        return ForumProfile::query()->where('customer_id', $customerId)->lockForUpdate()->first();
    }

    private static function writeCredit(ForumProfile $profile, int $delta, string $reason, string $key, ?int $orderId = null, bool $strict = true): void
    {
        if (ForumCreditLog::query()->where('source_key', $key)->exists()) {
            return;
        }

        $balance = (int) $profile->credit + $delta;
        if ($balance < 0) {
            if ($strict) {
                throw ValidationException::withMessages(['forum_credits' => __('front.forum.credit_short')]);
            }
            $delta = -1 * (int) $profile->credit;
            $balance = 0;
        }

        $profile->forceFill(['credit' => $balance])->save();
        ForumCreditLog::query()->create([
            'customer_id' => $profile->customer_id,
            'delta' => $delta,
            'balance' => $balance,
            'reason' => $reason,
            'source_key' => $key,
            'order_id' => $orderId,
        ]);
    }

    private static function writeExp(ForumProfile $profile, int $delta, string $reason, string $key): void
    {
        if (ForumExpLog::query()->where('source_key', $key)->exists()) {
            return;
        }

        $next = max(0, (int) $profile->exp + $delta);
        $profile->forceFill(['exp' => $next])->save();
        ForumExpLog::query()->create([
            'customer_id' => $profile->customer_id,
            'delta' => $delta,
            'reason' => $reason,
            'source_key' => $key,
        ]);
        ForumProfiles::syncLevel($profile);
        if ($delta > 0) {
            $customerId = (int) $profile->customer_id;
            DB::afterCommit(fn () => rescue(fn () => ForumMedals::evaluate($customerId)));
        }
    }
}
