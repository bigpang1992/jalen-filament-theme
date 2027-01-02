<?php

declare(strict_types=1);

namespace App\Contracts\Distribution;

use App\Models\Distribution\DistWithdrawal;

/**
 * 分销提现外部打款网关端口（人工凭证 / Stripe Connect / PayPal Payouts）。
 */
interface PayoutGatewayPort
{
    public function name(): string;

    /**
     * 发起打款，返回打款凭证/流水参考号（异步或人工模式返回 null 表示等待人工标记已打款）。
     */
    public function payout(DistWithdrawal $withdrawal): ?string;
}
