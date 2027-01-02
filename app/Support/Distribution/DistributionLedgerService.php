<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Models\Distribution\DistAccount;
use App\Models\Distribution\DistLedgerLog;
use App\Support\TableExists;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * 独立分销佣金账本（严格与 customers.balance 分离）：
 * 支持待结算 / 可提现 / 冻结 / 待偿欠款四桶原子记账，以 source_key 唯一索引保证幂等。
 */
final class DistributionLedgerService
{
    public static function accountFor(int $customerId): DistAccount
    {
        return DistAccount::query()->firstOrCreate(
            ['customer_id' => $customerId],
            [
                'pending_amount' => 0.00,
                'available_amount' => 0.00,
                'frozen_amount' => 0.00,
                'debt_amount' => 0.00,
                'total_earned' => 0.00,
                'total_withdrawn' => 0.00,
            ],
        );
    }

    public static function addPending(int $customerId, float $amount, string $sourceKey, ?int $orderId = null, string $memo = ''): bool
    {
        $amount = round($amount, 2);
        if ($customerId <= 0 || $amount <= 0 || ! TableExists::has('dist_accounts')) {
            return false;
        }

        return self::runAtomic(function () use ($customerId, $amount, $sourceKey, $orderId, $memo): bool {
            if (self::hasKey($sourceKey)) {
                return false;
            }

            $acc = self::lockAccount($customerId);
            $next = round((float) $acc->pending_amount + $amount, 2);
            $acc->forceFill(['pending_amount' => $next])->save();

            self::writeLog($sourceKey, $customerId, $orderId, 'commission_pending', 'pending', $amount, $next, $memo);

            return true;
        });
    }

    public static function cancelPending(int $customerId, float $amount, string $sourceKey, ?int $orderId = null, string $memo = ''): bool
    {
        $amount = round($amount, 2);
        if ($customerId <= 0 || $amount <= 0 || ! TableExists::has('dist_accounts')) {
            return false;
        }

        return self::runAtomic(function () use ($customerId, $amount, $sourceKey, $orderId, $memo): bool {
            if (self::hasKey($sourceKey)) {
                return false;
            }

            $acc = self::lockAccount($customerId);
            $deduct = min($amount, max(0.0, (float) $acc->pending_amount));
            $next = round((float) $acc->pending_amount - $deduct, 2);
            $acc->forceFill(['pending_amount' => $next])->save();

            self::writeLog($sourceKey, $customerId, $orderId, 'commission_cancel', 'pending', -$deduct, $next, $memo);

            return true;
        });
    }

    /** 将待结算金额转为可提现（入账自动优先抵扣 debt_amount）。 */
    public static function settleToAvailable(int $customerId, float $amount, string $sourceKey, ?int $orderId = null, string $memo = ''): bool
    {
        $amount = round($amount, 2);
        if ($customerId <= 0 || $amount <= 0 || ! TableExists::has('dist_accounts')) {
            return false;
        }

        return self::runAtomic(function () use ($customerId, $amount, $sourceKey, $orderId, $memo): bool {
            if (self::hasKey($sourceKey)) {
                return false;
            }

            $acc = self::lockAccount($customerId);
            $fromPending = min($amount, max(0.0, (float) $acc->pending_amount));
            $nextPending = round((float) $acc->pending_amount - $fromPending, 2);

            $debt = max(0.0, (float) $acc->debt_amount);
            $offset = min($debt, $amount);
            $credit = round($amount - $offset, 2);
            $nextDebt = round($debt - $offset, 2);
            $nextAvailable = round((float) $acc->available_amount + $credit, 2);
            $nextEarned = round((float) $acc->total_earned + $amount, 2);

            $acc->forceFill([
                'pending_amount' => $nextPending,
                'debt_amount' => $nextDebt,
                'available_amount' => $nextAvailable,
                'total_earned' => $nextEarned,
            ])->save();

            if ($fromPending > 0) {
                self::writeLog($sourceKey.':pending', $customerId, $orderId, 'commission_settle_out', 'pending', -$fromPending, $nextPending, $memo !== '' ? $memo : '转入可提现');
            }
            self::writeLog($sourceKey, $customerId, $orderId, 'commission_settle', 'available', $credit, $nextAvailable, $memo !== '' ? $memo : ($offset > 0 ? "抵扣欠款 {$offset}" : '佣金结算'));

            return true;
        });
    }

    /** 直接发放可提现金额（用于分红池发放，自动优先抵扣欠款）。 */
    public static function creditAvailable(int $customerId, float $amount, string $sourceKey, string $type = 'dividend', string $memo = ''): bool
    {
        $amount = round($amount, 2);
        if ($customerId <= 0 || $amount <= 0 || ! TableExists::has('dist_accounts')) {
            return false;
        }

        return self::runAtomic(function () use ($customerId, $amount, $sourceKey, $type, $memo): bool {
            if (self::hasKey($sourceKey)) {
                return false;
            }

            $acc = self::lockAccount($customerId);
            $debt = max(0.0, (float) $acc->debt_amount);
            $offset = min($debt, $amount);
            $credit = round($amount - $offset, 2);
            $nextAvailable = round((float) $acc->available_amount + $credit, 2);

            $acc->forceFill([
                'debt_amount' => round($debt - $offset, 2),
                'available_amount' => $nextAvailable,
                'total_earned' => round((float) $acc->total_earned + $amount, 2),
            ])->save();

            self::writeLog($sourceKey, $customerId, null, $type, 'available', $credit, $nextAvailable, $memo);

            return true;
        });
    }

    /** 已结算佣金售后冲正：先扣可提现，不足部分记入待偿欠款 debt_amount。 */
    public static function clawback(int $customerId, float $amount, string $sourceKey, ?int $orderId = null, string $memo = ''): bool
    {
        $amount = round($amount, 2);
        if ($customerId <= 0 || $amount <= 0 || ! TableExists::has('dist_accounts')) {
            return false;
        }

        return self::runAtomic(function () use ($customerId, $amount, $sourceKey, $orderId, $memo): bool {
            if (self::hasKey($sourceKey)) {
                return false;
            }

            $acc = self::lockAccount($customerId);
            $available = max(0.0, (float) $acc->available_amount);
            $deduct = min($available, $amount);
            $shortfall = round($amount - $deduct, 2);
            $nextAvailable = round($available - $deduct, 2);
            $nextDebt = round((float) $acc->debt_amount + $shortfall, 2);

            $acc->forceFill([
                'available_amount' => $nextAvailable,
                'debt_amount' => $nextDebt,
            ])->save();

            self::writeLog($sourceKey, $customerId, $orderId, 'commission_clawback', 'available', -$deduct, $nextAvailable, $shortfall > 0 ? "{$memo}（记欠款 {$shortfall}）" : $memo);

            return true;
        });
    }

    public static function freezeForWithdrawal(int $customerId, float $amount, string $sourceKey, string $memo = ''): void
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => '提现金额必须大于 0']);
        }

        self::runAtomic(function () use ($customerId, $amount, $sourceKey, $memo): void {
            $acc = self::lockAccount($customerId);
            if ((float) $acc->available_amount < $amount) {
                throw ValidationException::withMessages(['amount' => '可提现佣金余额不足']);
            }
            if ((float) $acc->debt_amount > 0) {
                throw ValidationException::withMessages(['amount' => '账户存在未抵扣欠款，暂不可提现']);
            }

            $nextAvailable = round((float) $acc->available_amount - $amount, 2);
            $nextFrozen = round((float) $acc->frozen_amount + $amount, 2);
            $acc->forceFill([
                'available_amount' => $nextAvailable,
                'frozen_amount' => $nextFrozen,
            ])->save();

            self::writeLog($sourceKey.':avail', $customerId, null, 'withdraw_freeze_out', 'available', -$amount, $nextAvailable, $memo);
            self::writeLog($sourceKey, $customerId, null, 'withdraw_freeze', 'frozen', $amount, $nextFrozen, $memo);
        });
    }

    public static function releaseWithdrawalFreeze(int $customerId, float $amount, string $sourceKey, string $memo = ''): void
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return;
        }

        self::runAtomic(function () use ($customerId, $amount, $sourceKey, $memo): void {
            if (self::hasKey($sourceKey)) {
                return;
            }

            $acc = self::lockAccount($customerId);
            $release = min($amount, max(0.0, (float) $acc->frozen_amount));
            $nextFrozen = round((float) $acc->frozen_amount - $release, 2);
            $nextAvailable = round((float) $acc->available_amount + $release, 2);
            $acc->forceFill([
                'frozen_amount' => $nextFrozen,
                'available_amount' => $nextAvailable,
            ])->save();

            self::writeLog($sourceKey.':frozen', $customerId, null, 'withdraw_unfreeze_out', 'frozen', -$release, $nextFrozen, $memo);
            self::writeLog($sourceKey, $customerId, null, 'withdraw_unfreeze', 'available', $release, $nextAvailable, $memo);
        });
    }

    public static function finalizeWithdrawalPaid(int $customerId, float $amount, string $sourceKey, string $memo = ''): void
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return;
        }

        self::runAtomic(function () use ($customerId, $amount, $sourceKey, $memo): void {
            if (self::hasKey($sourceKey)) {
                return;
            }

            $acc = self::lockAccount($customerId);
            $deduct = min($amount, max(0.0, (float) $acc->frozen_amount));
            $nextFrozen = round((float) $acc->frozen_amount - $deduct, 2);
            $acc->forceFill([
                'frozen_amount' => $nextFrozen,
                'total_withdrawn' => round((float) $acc->total_withdrawn + $deduct, 2),
            ])->save();

            self::writeLog($sourceKey, $customerId, null, 'withdraw_paid', 'frozen', -$deduct, $nextFrozen, $memo);
        });
    }

    private static function lockAccount(int $customerId): DistAccount
    {
        self::accountFor($customerId);

        /** @var DistAccount */
        return DistAccount::query()->whereKey($customerId)->lockForUpdate()->firstOrFail();
    }

    private static function hasKey(string $sourceKey): bool
    {
        return DistLedgerLog::query()->where('source_key', $sourceKey)->exists();
    }

    private static function writeLog(
        string $sourceKey,
        int $customerId,
        ?int $orderId,
        string $type,
        string $bucket,
        float $delta,
        float $balanceAfter,
        string $memo,
    ): void {
        DistLedgerLog::query()->create([
            'source_key' => $sourceKey,
            'customer_id' => $customerId,
            'order_id' => $orderId,
            'type' => $type,
            'bucket' => $bucket,
            'delta' => round($delta, 2),
            'balance_after' => round($balanceAfter, 2),
            'memo' => mb_substr($memo, 0, 255),
            'created_at' => now(),
        ]);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private static function runAtomic(callable $callback): mixed
    {
        return DB::transactionLevel() > 0 ? $callback() : DB::transaction($callback);
    }
}
