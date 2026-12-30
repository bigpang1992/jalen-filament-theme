<?php

declare(strict_types=1);

namespace App\Support\Shop\Checkout;

use App\Models\Shop\ShopCoupon;
use App\Support\Shop\ShopDigital;
use App\Support\Shop\ShopForumCheckout;
use App\Support\ShopCart;
use App\Support\ShopCouponBook;
use App\Support\ShopMember;
use App\Support\ShopMoney;
use App\Support\ShopPoints;
use Illuminate\Support\Collection;

final class ShopCheckoutQuote
{
    /**
     * @param  Collection<int, array<string, mixed>>|null  $lines
     * @return array{subtotal: float, shipping: float, coupon: float, points: float, tax: float, tax_rate: float, payable: float, coupon_code: string, points_used: int, forum_credits: float, forum_credits_used: int}
     */
    public static function calculate(?string $couponCode = null, int $points = 0, ?string $deliveryType = null, ?int $forumCredits = null, ?Collection $lines = null): array
    {
        $lines ??= ShopCart::lines(true);
        $subtotal = round((float) $lines->sum('line'), 2);
        $deliveryType = $deliveryType ?: (string) session('shop_delivery', 'express');
        $digital = ShopDigital::cartMode($lines) === ShopDigital::DELIVERY;
        $shipping = $digital || $deliveryType === 'pickup' ? 0.0 : ShopCart::shippingFor($lines, $subtotal);
        $couponCode = strtoupper(trim((string) $couponCode));
        $couponOff = 0.0;
        $member = ShopMember::user();

        if ($couponCode !== '') {
            $coupon = ShopCouponBook::findOpen($couponCode)
                ?? ShopCoupon::query()->where('code', $couponCode)->first();
            if ($coupon && ShopCouponBook::canUse($member, $coupon)) {
                $couponOff = ShopCouponBook::discount($coupon, $subtotal);
            }
        }

        $afterCoupon = max(0, $subtotal - $couponOff);
        $pointsUsed = 0;
        $pointsOff = 0.0;
        if ($member && $points > 0) {
            $pointsUsed = min($points, ShopPoints::maxUsable($member, $afterCoupon));
            $pointsOff = min($afterCoupon, ShopPoints::discountFor($pointsUsed));
        }

        $net = max(0, $afterCoupon - $pointsOff);
        $forum = ShopForumCheckout::creditQuote($member, $forumCredits ?? (int) session(ShopForumCheckout::SESSION_KEY, 0), $net);
        $net = max(0, $net - $forum['discount']);
        $taxRate = ShopMoney::taxRate();
        $tax = round(($net + $shipping) * $taxRate / 100, 2);
        $payable = round($net + $tax + $shipping, 2);

        return [
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'coupon' => $couponOff,
            'points' => $pointsOff,
            'tax' => $tax,
            'tax_rate' => $taxRate,
            'payable' => $payable,
            'coupon_code' => $couponOff > 0 ? $couponCode : '',
            'points_used' => $pointsUsed,
            'forum_credits' => $forum['discount'],
            'forum_credits_used' => $forum['used'],
        ];
    }
}
