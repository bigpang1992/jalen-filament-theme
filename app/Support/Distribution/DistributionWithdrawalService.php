<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Enums\Distribution\WithdrawalStatus;
use App\Models\Distribution\DistWithdrawal;
use App\Models\Shop\Customer;
use App\Support\ShopWallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * 佣金提现与转商城消费余额服务（冻结 -> 审核 -> 打款凭证 / 驳回解冻）。
 */
final class DistributionWithdrawalService
{
    public static function apply(Customer $customer, float $amount, string $method, ?string $payoutAccount = null): DistWithdrawal
    {
        $settings = DistributionSettings::current();
        $amount = round($amount, 2);

        if ($amount < (float) $settings->min_withdraw) {
            throw ValidationException::withMessages(['amount' => '低于最低提现金额 '.number_format((float) $settings->min_withdraw, 2)]);
        }

        $dailyLimit = (float) ($settings->getAttribute('daily_withdraw_limit') ?? 0.0);

        $allowed = ['bank', 'paypal', 'stripe_connect'];
        if ($settings->allow_transfer_to_wallet) {
            $allowed[] = 'wallet';
        }
        if (! in_array($method, $allowed, true)) {
            throw ValidationException::withMessages(['method' => '不支持的提现方式']);
        }

        if ($method !== 'wallet' && blank($payoutAccount)) {
            throw ValidationException::withMessages(['payout_account' => '请填写收款账户信息']);
        }

        // 美国 IRS 1099-NEC 合规：开启拦截后，年度已结算 + 本次提现超过阈值且未通过税务核验则拦截外部提现
        if ($method !== 'wallet' && (bool) ($settings->getAttribute('require_tax_over_threshold') ?? false)) {
            if (! DistributionAgreementService::hasAgreed($customer)) {
                throw ValidationException::withMessages(['agreement' => (string) __('distribution.front.agreement_required')]);
            }
            $threshold = (float) $settings->tax_threshold;
            $annual = DistributionTaxService::annual1099Report((int) now()->year)->firstWhere('customer_id', (int) $customer->id);
            $ytd = (float) ($annual['total_settled'] ?? 0.0);
            if ($ytd >= $threshold || ($ytd + $amount) >= $threshold) {
                $verified = \App\Models\Distribution\DistTaxProfile::query()
                    ->where('customer_id', $customer->id)
                    ->where('status', 'verified')
                    ->exists();
                if (! $verified) {
                    throw ValidationException::withMessages(['tax' => '年度累计收益已达报税阈值，请先完成并审核通过 W-9/W-8BEN 税务资料后再提现']);
                }
            }
        }

        return DB::transaction(function () use ($customer, $amount, $method, $payoutAccount, $settings, $dailyLimit): DistWithdrawal {
            // 在事务内先冻结余额（锁定 dist_accounts 行）再核查当日累计提现额，防止并发双发绕过限额
            $number = self::nextNumber();
            DistributionLedgerService::freezeForWithdrawal((int) $customer->id, $amount, 'wd:freeze:'.$number, '申请提现 '.$number);

            if ($dailyLimit > 0) {
                $todaySum = (float) DistWithdrawal::query()
                    ->where('customer_id', $customer->id)
                    ->where('created_at', '>=', now()->startOfDay())
                    ->whereNotIn('status', [WithdrawalStatus::Rejected->value, WithdrawalStatus::Cancelled->value])
                    ->sum('amount');
                if (($todaySum + $amount) > $dailyLimit + 0.001) {
                    throw ValidationException::withMessages(['amount' => '超出单日提现上限 '.number_format($dailyLimit, 2)]);
                }
            }

            $feeRate = $method === 'wallet' ? 0.0 : max(0.0, (float) $settings->withdraw_fee_rate);
            $fee = round($amount * $feeRate / 100, 2);
            $net = round(max(0.0, $amount - $fee), 2);

            $withdrawal = DistWithdrawal::query()->create([
                'number' => $number,
                'customer_id' => $customer->id,
                'amount' => $amount,
                'fee' => $fee,
                'net_amount' => $net,
                'method' => $method,
                'payout_account' => $method === 'wallet' ? 'SHOP_WALLET' : trim((string) $payoutAccount),
                'status' => WithdrawalStatus::Pending,
            ]);

            if ($method === 'wallet') {
                return self::markPaid($withdrawal, null, '自动转入商城余额');
            }

            return $withdrawal;
        });
    }

    public static function approve(DistWithdrawal $withdrawal, ?int $adminUserId = null): DistWithdrawal
    {
        return DB::transaction(function () use ($withdrawal, $adminUserId): DistWithdrawal {
            $locked = DistWithdrawal::query()->lockForUpdate()->findOrFail($withdrawal->id);
            if ($locked->status !== WithdrawalStatus::Pending) {
                throw ValidationException::withMessages(['status' => '仅待审核提现单可通过']);
            }

            $locked->forceFill([
                'status' => WithdrawalStatus::Approved,
                'admin_user_id' => $adminUserId,
                'reviewed_at' => now(),
            ])->save();

            return $locked;
        });
    }

    public static function markPaid(DistWithdrawal $withdrawal, ?int $adminUserId = null, string $voucherNote = ''): DistWithdrawal
    {
        return DB::transaction(function () use ($withdrawal, $adminUserId, $voucherNote): DistWithdrawal {
            $locked = DistWithdrawal::query()->lockForUpdate()->findOrFail($withdrawal->id);
            if ($locked->status === WithdrawalStatus::Paid) {
                return $locked;
            }
            if (! in_array($locked->status, [WithdrawalStatus::Pending, WithdrawalStatus::Approved], true)) {
                throw ValidationException::withMessages(['status' => '当前状态不可确认打款']);
            }

            DistributionLedgerService::finalizeWithdrawalPaid(
                (int) $locked->customer_id,
                (float) $locked->amount,
                'wd:paid:'.$locked->number,
                '提现打款完成 '.$locked->number,
            );

            if ($locked->method === 'wallet') {
                $customer = Customer::query()->find($locked->customer_id);
                if ($customer) {
                    ShopWallet::add($customer, (float) $locked->net_amount, 'dist_transfer');
                }
            }

            $locked->forceFill([
                'status' => WithdrawalStatus::Paid,
                'voucher_note' => mb_substr(trim($voucherNote), 0, 255),
                'admin_user_id' => $adminUserId ?? $locked->admin_user_id,
                'reviewed_at' => $locked->reviewed_at ?? now(),
                'paid_at' => now(),
            ])->save();

            DB::afterCommit(static fn () => DistributionNotifier::withdrawalPaid($locked));

            return $locked;
        });
    }

    public static function reject(DistWithdrawal $withdrawal, ?int $adminUserId = null, string $reason = ''): DistWithdrawal
    {
        return DB::transaction(function () use ($withdrawal, $adminUserId, $reason): DistWithdrawal {
            $locked = DistWithdrawal::query()->lockForUpdate()->findOrFail($withdrawal->id);
            if (! in_array($locked->status, [WithdrawalStatus::Pending, WithdrawalStatus::Approved], true)) {
                throw ValidationException::withMessages(['status' => '当前状态不可驳回']);
            }

            DistributionLedgerService::releaseWithdrawalFreeze(
                (int) $locked->customer_id,
                (float) $locked->amount,
                'wd:reject:'.$locked->number,
                '提现驳回解冻 '.$locked->number,
            );

            $locked->forceFill([
                'status' => WithdrawalStatus::Rejected,
                'reject_reason' => mb_substr(trim($reason), 0, 255),
                'admin_user_id' => $adminUserId,
                'reviewed_at' => now(),
            ])->save();

            DB::afterCommit(static fn () => DistributionNotifier::withdrawalRejected($locked));

            return $locked;
        });
    }

    private static function nextNumber(): string
    {
        do {
            $number = 'WD'.now()->format('ymdHis').Str::upper(Str::random(4));
        } while (DistWithdrawal::query()->where('number', $number)->exists());

        return $number;
    }
}
