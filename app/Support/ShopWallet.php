<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Shop\Customer;
use App\Models\Shop\ShopWalletLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ShopWallet
{
    /** 自助充值仅本地/测试演示可用；production 与其它非 local 环境关闭。 */
    public static function allowsSelfRecharge(): bool
    {
        return app()->environment(['local', 'testing']);
    }

    public static function debtOf(int $customerId): float
    {
        if ($customerId <= 0 || ! TableExists::has('shop_wallet_accounts')) {
            return 0.0;
        }

        return round((float) (DB::table('shop_wallet_accounts')->where('customer_id', $customerId)->value('wallet_debt') ?? 0), 2);
    }

    public static function addDebt(int $customerId, float $shortfall): float
    {
        $shortfall = round(max(0, $shortfall), 2);
        if ($customerId <= 0 || $shortfall <= 0 || ! TableExists::has('shop_wallet_accounts')) {
            return 0.0;
        }

        $run = function () use ($customerId, $shortfall): float {
            $row = DB::table('shop_wallet_accounts')->where('customer_id', $customerId)->lockForUpdate()->first();
            $next = round(max(0, (float) ($row->wallet_debt ?? 0)) + $shortfall, 2);
            $now = now();
            if ($row) {
                DB::table('shop_wallet_accounts')
                    ->where('customer_id', $customerId)
                    ->update(['wallet_debt' => $next, 'updated_at' => $now]);
            } else {
                DB::table('shop_wallet_accounts')->insert([
                    'customer_id' => $customerId,
                    'wallet_debt' => $next,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            return $next;
        };

        return DB::transactionLevel() > 0 ? $run() : DB::transaction($run);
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
                $delta = self::offsetDebt((int) $locked->id, $delta);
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
    private static function offsetDebt(int $customerId, float $credit): float
    {
        if (! TableExists::has('shop_wallet_accounts')) {
            return $credit;
        }

        $row = DB::table('shop_wallet_accounts')->where('customer_id', $customerId)->lockForUpdate()->first();
        $debt = round(max(0, (float) ($row->wallet_debt ?? 0)), 2);
        if ($debt <= 0) {
            return $credit;
        }

        $applied = min($credit, $debt);
        DB::table('shop_wallet_accounts')
            ->where('customer_id', $customerId)
            ->update([
                'wallet_debt' => round($debt - $applied, 2),
                'updated_at' => now(),
            ]);

        return round($credit - $applied, 2);
    }
}
