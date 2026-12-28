<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Shop\Customer;
use App\Support\AppModules;

/** 论坛等级映射的商城会员组折扣与会员套餐折扣，取最优一档，不叠加。 */
final class ForumDiscounts
{
    public static function bestRate(Customer $customer, float $base): float
    {
        if (! AppModules::hasForum() || ! $customer->isMember()) {
            return $base;
        }

        return min($base, once(fn (): float => self::forumRate($customer)));
    }

    private static function forumRate(Customer $customer): float
    {
        $profile = ForumProfiles::for($customer);
        if ($profile->isBanned()) {
            return 1.0;
        }
        $rate = ForumMemberships::activePlan((int) $customer->id)?->payRate() ?? 1.0;
        if (! ForumSettings::bool('group_discount_enabled')) {
            return $rate;
        }

        $group = ForumProfiles::effectiveGroup($profile);
        $mapped = $group?->shop_customer_group_id ? $group->shopCustomerGroup : null;
        if ($mapped && $mapped->is_active) {
            $rate = min($rate, $mapped->payRate());
        }

        return $rate;
    }
}
