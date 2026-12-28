<?php

namespace App\Support;

use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\ShopCoupon;
use App\Models\Shop\ShopCouponUsage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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

    public static function canUse(?Customer $customer, ShopCoupon $coupon, bool $locked = false): bool
    {
        if (! $customer) {
            return ! AppModules::hasForum() && $coupon->isOpen();
        }

        $usages = self::usagesOf($customer, $coupon, $locked);
        if ($usages->whereNull('used_at')->isNotEmpty()) {
            return $coupon->is_active
                && (! $coupon->starts_at || $coupon->starts_at->lte(now()))
                && (! $coupon->ends_at || $coupon->ends_at->gte(now()));
        }

        if (! $coupon->isOpen()) {
            return false;
        }

        return $usages->whereNotNull('used_at')->count() < max(1, (int) $coupon->per_customer);
    }

    public static function redeem(Order $order, ?Customer $member, Customer $customer, string $code): void
    {
        $coupon = ShopCoupon::query()->where('code', $code)->lockForUpdate()->first();
        if (! $coupon || ! self::canUse($member, $coupon, true)) {
            if (AppModules::hasForum()) {
                throw ValidationException::withMessages(['coupon_code' => __('forum_commerce.error_coupon')]);
            }

            return;
        }

        $order->forceFill(['coupon_id' => $coupon->id])->save();
        $usage = $member
            ? ShopCouponUsage::query()
                ->where('coupon_id', $coupon->id)
                ->where('customer_id', $customer->id)
                ->whereNull('used_at')
                ->lockForUpdate()
                ->first()
            : null;
        if ($usage) {
            $usage->forceFill([
                'order_id' => $order->id,
                'used_at' => now(),
            ])->save();

            return;
        }

        ShopCouponUsage::query()->create([
            'coupon_id' => $coupon->id,
            'customer_id' => $customer->id,
            'order_id' => $order->id,
            'used_at' => now(),
        ]);
        $coupon->increment('claimed');
    }

    public static function claim(Customer $customer, ShopCoupon $coupon): bool
    {
        if (! AppModules::hasForum()) {
            return self::issue($customer, $coupon);
        }

        return DB::transaction(function () use ($customer, $coupon): bool {
            $locked = ShopCoupon::query()->whereKey($coupon->id)->lockForUpdate()->first();
            if (! $locked || ! self::issue($customer, $locked, true)) {
                return false;
            }
            $coupon->setRawAttributes($locked->getAttributes(), true);

            return true;
        });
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

    private static function issue(Customer $customer, ShopCoupon $coupon, bool $locked = false): bool
    {
        if (! $coupon->isOpen()) {
            return false;
        }

        if (self::usagesOf($customer, $coupon, $locked)->count() >= max(1, (int) $coupon->per_customer)) {
            return false;
        }

        ShopCouponUsage::query()->create([
            'coupon_id' => $coupon->id,
            'customer_id' => $customer->id,
        ]);
        $coupon->increment('claimed');

        return true;
    }

    /** @return Collection<int, ShopCouponUsage> */
    private static function usagesOf(Customer $customer, ShopCoupon $coupon, bool $locked): Collection
    {
        $query = ShopCouponUsage::query()
            ->where('coupon_id', $coupon->id)
            ->where('customer_id', $customer->id);
        // 持有优惠券行锁时用当前读，避免可重复读快照漏掉刚提交的用量。
        if ($locked && AppModules::hasForum()) {
            $query->lockForUpdate();
        }

        return $query->get(['id', 'used_at']);
    }
}
