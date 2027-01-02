<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Models\Distribution\DistAgreement;
use App\Models\Shop\Customer;
use App\Support\TableExists;

/**
 * 美国 FTC 分销协议与披露声明签署留痕。
 */
final class DistributionAgreementService
{
    public const CURRENT_VERSION = '2027.1';

    public static function hasAgreed(Customer $customer): bool
    {
        if (! TableExists::has('dist_agreements')) {
            return false;
        }

        return DistAgreement::query()
            ->where('customer_id', $customer->id)
            ->where('version', self::CURRENT_VERSION)
            ->exists();
    }

    public static function record(Customer $customer, ?string $ip = null): DistAgreement
    {
        return DistAgreement::query()->updateOrCreate(
            ['customer_id' => $customer->id],
            [
                'version' => self::CURRENT_VERSION,
                'agreed_at' => now(),
                'ip' => $ip,
            ],
        );
    }
}
