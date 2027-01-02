<?php

declare(strict_types=1);

namespace App\Support\Distribution\Payout;

use App\Contracts\Distribution\PayoutGatewayPort;
use App\Models\Distribution\DistWithdrawal;

/**
 * 默认人工打款适配器：通过后台审核并录入银行 ACH / PayPal 转账凭证完成打款。
 */
final class ManualPayoutGateway implements PayoutGatewayPort
{
    public function name(): string
    {
        return 'manual';
    }

    public function payout(DistWithdrawal $withdrawal): ?string
    {
        return null;
    }
}
