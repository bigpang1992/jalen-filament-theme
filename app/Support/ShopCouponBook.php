<?php

namespace App\Support;

use App\Models\Shop\Customer;
use App\Models\Shop\ShopCoupon;
use App\Models\Shop\ShopCouponUsage;

final class ShopCouponBook
{
    public static function findOpen(string $code): ?ShopCoupon
    {
        $coupon = ShopCoupon::query()->where('code', strtoupper(trim($code)))->first();

        return $coupon && $coupon->isOpen() ? $coupon : null;
    }

    public static function discount(ShopCoupon $coupon, float $subtotal): float
    {
        if ($subtotal < (float) $coupon->min_amount) {
            return 0.0;
        }

        if ($coupon->type === 'percent') {
            return round($subtotal * min(90, max(0, (float) $coupon->value)) / 100, 2);
        }

        return round(min($subtotal, (float) $coupon->value), 2);
    }

    public static function canUse(?Customer $customer, ShopCoupon $coupon): bool
    {
        if (! $customer) {
            return $coupon->isOpen();
        }

        $unused = ShopCouponUsage::query()
            ->where('coupon_id', $coupon->id)
            ->where('customer_id', $customer->id)
            ->whereNull('used_at')
            ->exists();
        if ($unused) {
            return $coupon->is_active
                && (! $coupon->starts_at || $coupon->starts_at->lte(now()))
                && (! $coupon->ends_at || $coupon->ends_at->gte(now()));
        }

        if (! $coupon->isOpen()) {
            return false;
        }

        $used = ShopCouponUsage::query()
            ->where('coupon_id', $coupon->id)
            ->where('customer_id', $customer->id)
            ->whereNotNull('used_at')
            ->count();

        return $used < max(1, (int) $coupon->per_customer);
    }

    public static function claim(Customer $customer, ShopCoupon $coupon): bool
    {
        if (! $coupon->isOpen()) {
            return false;
        }

        $owned = ShopCouponUsage::query()
            ->where('coupon_id', $coupon->id)
            ->where('customer_id', $customer->id)
            ->count();
        if ($owned >= max(1, (int) $coupon->per_customer)) {
            return false;
        }

        ShopCouponUsage::query()->create([
            'coupon_id' => $coupon->id,
            'customer_id' => $customer->id,
        ]);
        $coupon->increment('claimed');

        return true;
    }

    public static function giftOnRegister(Customer $customer): int
    {
        $gifted = 0;
        $coupons = ShopCoupon::query()->where('is_register_gift', true)->where('is_active', true)->get();
        foreach ($coupons as $coupon) {
            if (self::claim($customer, $coupon)) {
                $gifted++;
            }
        }

        return $gifted;
    }
}
