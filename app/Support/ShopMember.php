<?php

namespace App\Support;

use App\Models\Shop\Customer;
use App\Support\Forum\ForumDiscounts;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

final class ShopMember
{
    public static function user(): ?Customer
    {
        $user = Auth::guard('shop')->user();

        return $user instanceof Customer ? $user : null;
    }

    public static function check(): bool
    {
        return self::user() instanceof Customer;
    }

    public static function id(): ?int
    {
        return self::user()?->id;
    }

    public static function groupPayRate(): float
    {
        $member = self::user();
        if (! $member || ! TableExists::has('shop_customer_groups') || ! Schema::hasColumn('customers', 'customer_group_id')) {
            return 1.0;
        }
        $group = $member->customerGroup;
        $rate = $group && $group->is_active ? $group->payRate() : 1.0;

        return ForumDiscounts::bestRate($member, $rate);
    }
}
