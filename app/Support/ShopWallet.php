<?php

namespace App\Support;

use App\Models\Shop\Customer;
use App\Models\Shop\ShopWalletLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class ShopWallet
{
    /** 自助充值仅本地/测试演示可用；production 与其它非 local 环境关闭。 */
    public static function allowsSelfRecharge(): bool
    {
        return app()->environment(['local', 'testing']);
    }

    public static function add(Customer $customer, float $delta, string $reason, ?int $orderId = null, bool $strict = true): void
    {
        $delta = round($delta, 2);
        if ($delta === 0.0) {
            return;
        }

        $run = function () use ($customer, $delta, $reason, $orderId, $strict): void {
            $locked = Customer::query()->lockForUpdate()->find($customer->id);
            if (! $locked) {
                return;
            }

            if ($delta > 0) {
                $delta = self::offsetDebt($locked, $delta);
                $customer->forceFill(['wallet_debt' => $locked->wallet_debt]);
                if ($delta === 0.0) {
                    return;
                }
            }

            $next = round((float) $locked->balance + $delta, 2);
            if ($next < 0) {
                if ($strict) {
                    throw ValidationException::withMessages(['wallet' => __('front.shop.wallet_short')]);
                }
                $delta = -1 * (float) $locked->balance;
                $next = 0.0;
                if ($delta === 0.0) {
                    return;
                }
            }

            $locked->forceFill(['balance' => $next])->save();
            $customer->forceFill(['balance' => $next]);

            ShopWalletLog::query()->create([
                'customer_id' => $locked->id,
                'delta' => $delta,
                'balance' => $next,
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

    /** 入账优先抵扣迟付退款记下的待偿，返回仍可进入余额的金额。 */
    private static function offsetDebt(Customer $locked, float $credit): float
    {
        if (! Schema::hasColumn('customers', 'wallet_debt')) {
            return $credit;
        }

        $debt = round(max(0, (float) $locked->wallet_debt), 2);
        if ($debt <= 0) {
            return $credit;
        }

        $applied = min($credit, $debt);
        $locked->forceFill(['wallet_debt' => round($debt - $applied, 2)])->save();

        return round($credit - $applied, 2);
    }
}
