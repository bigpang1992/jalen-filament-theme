<?php

namespace App\Support;

use App\Models\Shop\Customer;
use App\Models\Shop\ShopPointLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ShopPoints
{
    public const REDEEM_RATE = 100;

    public static function discountFor(int $points): float
    {
        return round(max(0, $points) / self::REDEEM_RATE, 2);
    }

    public static function maxUsable(Customer $customer, float $payable): int
    {
        $byMoney = (int) floor(max(0, $payable) * 0.2 * self::REDEEM_RATE);

        return max(0, min((int) $customer->points, $byMoney));
    }

    public static function add(Customer $customer, int $delta, string $reason, ?int $orderId = null, bool $strict = true): void
    {
        if ($delta === 0) {
            return;
        }

        $run = function () use ($customer, $delta, $reason, $orderId, $strict): void {
            $locked = Customer::query()->lockForUpdate()->find($customer->id);
            if (! $locked) {
                return;
            }
            if ($delta < 0 && (int) $locked->points + $delta < 0) {
                if ($strict) {
                    throw ValidationException::withMessages(['points' => __('front.shop.points_short')]);
                }
                $delta = -1 * (int) $locked->points;
                if ($delta === 0) {
                    return;
                }
            }

            $balance = (int) $locked->points + $delta;
            $locked->forceFill(['points' => $balance])->save();
            $customer->forceFill(['points' => $balance]);

            ShopPointLog::query()->create([
                'customer_id' => $locked->id,
                'delta' => $delta,
                'balance' => $balance,
                'reason' => $reason,
                'order_id' => $orderId,
            ]);
        };

        if (DB::transactionLevel() > 0) {
            $run();

            return;
        }

        DB::transaction($run);
    }
}
