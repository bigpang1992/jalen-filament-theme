<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Models\Distribution\DistOrderCommission;
use App\Models\Distribution\DistRiskFlag;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Support\TableExists;

/**
 * 分销风控预警检测（不阻断正常成交，异常写入 dist_risk_flags 供后台人工核查）。
 */
final class DistributionRiskService
{
    public static function inspectOrder(Order $order): int
    {
        if (! TableExists::has('dist_risk_flags')) {
            return 0;
        }

        $order->loadMissing(['customer', 'address']);
        $buyer = $order->customer;
        if (! $buyer) {
            return 0;
        }

        $beneficiaryIds = DistOrderCommission::query()
            ->where('order_id', $order->id)
            ->pluck('beneficiary_id')
            ->unique()
            ->reject(static fn ($id): bool => (int) $id === (int) $buyer->id)
            ->values();

        if ($beneficiaryIds->isEmpty()) {
            return 0;
        }

        $beneficiaries = Customer::query()->whereIn('id', $beneficiaryIds->all())->with('shopAddresses')->get();
        $buyerPhone = self::digits((string) ($buyer->phone ?? ''));
        $buyerStreet = self::cleanStreet((string) ($order->address->street ?? ''));
        $buyerZip = UsRegionNormalizer::normalizeZip((string) ($order->address->zip ?? ''));

        $flagged = 0;
        foreach ($beneficiaries as $agent) {
            if ($buyerPhone !== '' && strlen($buyerPhone) >= 7 && $buyerPhone === self::digits((string) ($agent->phone ?? ''))) {
                $flagged += self::flag($order, (int) $agent->id, 'same_phone', 'high', "买家与受益人手机号相同（订单 {$order->number}）");
            }

            if ($buyerStreet !== '' && $buyerZip !== null) {
                $matchedAddr = $agent->shopAddresses->contains(static function ($addr) use ($buyerStreet, $buyerZip): bool {
                    return self::cleanStreet((string) ($addr->street ?? '')) === $buyerStreet
                        && UsRegionNormalizer::normalizeZip((string) ($addr->zip ?? '')) === $buyerZip;
                });
                if ($matchedAddr) {
                    $flagged += self::flag($order, (int) $agent->id, 'same_address', 'medium', "买家收货地址与受益人常驻地址相同（订单 {$order->number}）");
                }
            }
        }

        return $flagged;
    }

    private static function flag(Order $order, int $customerId, string $rule, string $severity, string $detail): int
    {
        $exists = DistRiskFlag::query()
            ->where('order_id', $order->id)
            ->where('customer_id', $customerId)
            ->where('rule', $rule)
            ->exists();
        if ($exists) {
            return 0;
        }

        DistRiskFlag::query()->create([
            'order_id' => $order->id,
            'customer_id' => $customerId,
            'rule' => $rule,
            'severity' => $severity,
            'detail' => mb_substr($detail, 0, 255),
            'status' => 'open',
        ]);

        return 1;
    }

    private static function digits(string $value): string
    {
        return (string) preg_replace('/\D/', '', $value);
    }

    private static function cleanStreet(string $value): string
    {
        return strtolower(trim((string) preg_replace('/\s+/', ' ', $value)));
    }
}
