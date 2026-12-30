<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Contracts\ForumOrderRewardPort;
use App\Models\Forum\ForumCreditLog;
use App\Models\Forum\ForumExpLog;
use App\Models\Forum\ForumProfile;

/**
 * 论坛积分/经验账本的订单侧防腐实现：外部域禁止直接读写 forum_profiles / forum_exp_logs / forum_credit_logs。
 */
final class ForumOrderRewardService implements ForumOrderRewardPort
{
    public function expPerYuan(): int
    {
        return ForumSettings::int('exp_order_per_yuan');
    }

    public function hasRedeemedCredits(int $orderId, int $customerId): bool
    {
        return $customerId > 0
            && ForumCreditLog::query()->where('source_key', 'redeem:'.$orderId)->exists();
    }

    public function refundCredits(int $customerId, int $credits, int $orderId, ?int $itemId = null): void
    {
        if ($credits <= 0 || $customerId <= 0) {
            return;
        }
        $key = $itemId !== null ? 'refund:'.$orderId.':'.$itemId : 'refund:'.$orderId;
        ForumRewards::changeCredit($customerId, $credits, ForumRewards::REFUND, $key, $orderId);
    }

    public function clawbackOrderExp(int $orderId, int $desiredExp, string $sourceKey): void
    {
        $award = ForumExpLog::query()->where('source_key', ForumRewards::ORDER.':'.$orderId)->first();
        if (! $award || $award->delta <= 0) {
            return;
        }
        $profile = ForumProfile::query()->where('customer_id', $award->customer_id)->lockForUpdate()->first();
        if (! $profile || ForumExpLog::query()->where('source_key', $sourceKey)->exists()) {
            return;
        }

        $baseKey = ForumRewards::CLAWBACK.':'.ForumRewards::ORDER.':'.$orderId;
        $taken = (int) ForumExpLog::query()
            ->where('customer_id', $award->customer_id)
            ->where(fn ($query) => $query->where('source_key', $baseKey)->orWhere('source_key', 'like', $baseKey.':%'))
            ->sum('delta');
        $delta = $award->delta + $taken - min($award->delta, max(0, $desiredExp));
        if ($delta <= 0) {
            return;
        }

        $profile->forceFill(['exp' => max(0, (int) $profile->exp - $delta)])->save();
        ForumExpLog::query()->create([
            'customer_id' => $profile->customer_id,
            'delta' => -$delta,
            'reason' => ForumRewards::CLAWBACK,
            'source_key' => $sourceKey,
        ]);
        ForumProfiles::syncLevel($profile);
    }
}
