<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Enums\PaymentMethod;
use App\Enums\ProductKind;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Support\AppModules;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumPaidThreads;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumRewards;
use App\Support\Forum\ForumSettings;
use App\Support\Shop\Payment\PaymentSettlement;
use App\Support\Shop\Payment\ShopPayments;
use App\Support\ShopCart;
use App\Support\TableExists;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * 论坛商城对结算的扩展。论坛积分在商城积分之后、只抵扣剩余金额，两套账本互不混用。
 */
final class ShopForumCheckout
{
    public const SESSION_KEY = 'forum_credits';

    public static function isRedeemEnabled(): bool
    {
        return AppModules::hasForum() && ForumSettings::bool('credit_redeem_enabled');
    }

    public static function maxCredits(Customer $customer, float $remaining): int
    {
        if (! self::isRedeemEnabled() || $remaining <= 0) {
            return 0;
        }
        $rate = ForumSettings::int('credit_redeem_rate');
        $cap = $remaining * ForumSettings::int('credit_redeem_max_percent') / 100;

        return max(0, min(ForumRewards::balance((int) $customer->id), (int) floor($cap * $rate)));
    }

    /** @return array{used: int, discount: float} */
    public static function creditQuote(?Customer $member, int $requested, float $remaining): array
    {
        if (! $member || $requested <= 0 || ! self::isRedeemEnabled()) {
            return ['used' => 0, 'discount' => 0.0];
        }
        $used = min($requested, self::maxCredits($member, $remaining));
        $discount = min($remaining, round($used / ForumSettings::int('credit_redeem_rate'), 2));

        return $discount > 0 ? ['used' => $used, 'discount' => $discount] : ['used' => 0, 'discount' => 0.0];
    }

    /** @param  Collection<int, array<string, mixed>>  $lines */
    public static function assertCheckout(Collection $lines, ?Customer $member, PaymentMethod $method): void
    {
        if (! AppModules::hasForum()) {
            return;
        }
        if ($member && ForumProfiles::for($member)->isBanned()) {
            ForumAccess::deny('banned');
        }

        if (! ShopDigital::hasDigital($lines)) {
            return;
        }
        if (! $member) {
            throw ValidationException::withMessages(['cart' => __('front.forum.error_digital_login')]);
        }
        if ($method === PaymentMethod::CashOnDelivery) {
            throw ValidationException::withMessages(['payment_method' => __('front.forum.error_digital_cod')]);
        }

        foreach ($lines as $line) {
            if (ShopDigital::isDigital($line['product'])) {
                self::assertLine($member, $line);
            }
        }
    }

    /** @param  Collection<int, array<string, mixed>>  $lines */
    public static function lockPaidThreads(Collection $lines): void
    {
        if (! AppModules::hasForum()) {
            return;
        }
        ForumPaidThreads::lockForProducts($lines
            ->filter(fn (array $line): bool => ShopDigital::kindOf($line['product']) === ProductKind::PaidThread)
            ->map(fn (array $line): int => (int) $line['product']->id)
            ->values()
            ->all());
    }

    /** 在已锁定买家的事务内复核，防止并发重复购买同一付费帖。 */
    public static function isDigitalCart(Customer $member): bool
    {
        if (! AppModules::hasForum()) {
            return false;
        }
        $lines = ShopCart::lines(true);
        $mode = ShopDigital::cartMode($lines);
        if ($mode === ProductKind::Physical->value) {
            return false;
        }
        self::assertCheckout($lines, $member, PaymentMethod::DemoOnline);

        return $mode === ShopDigital::DELIVERY;
    }

    /** @param  array<string, mixed>  $line */
    private static function assertLine(Customer $member, array $line): void
    {
        $product = $line['product'];
        if ($line['group_id']) {
            throw ValidationException::withMessages(['cart' => __('front.forum.error_digital_group')]);
        }
        $kind = ShopDigital::kindOf($product);
        if ($kind === ProductKind::PaidThread) {
            if ((int) $line['qty'] !== 1) {
                ForumAccess::deny('already_unlocked');
            }
            ForumPaidThreads::assertPurchasable($member, $product);
        }
        if ($kind === ProductKind::Membership && ! $product->membershipPlan?->is_active) {
            throw ValidationException::withMessages(['cart' => __('front.shop.sold_out')]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function digitalReceiver(array $data, Customer $member): array
    {
        return [
            ...$data,
            'name' => $member->name,
            'phone' => (string) $member->phone,
            'email' => $member->email,
            'city' => '',
            'street' => '',
        ];
    }

    /** @param  array<string, mixed>  $quote */
    public static function afterPlaced(Order $order, ?Customer $member, array $quote): void
    {
        if (! AppModules::hasForum()) {
            return;
        }
        $used = (int) ($quote['forum_credits_used'] ?? 0);
        if ($member && $used > 0) {
            $order->forceFill([
                'forum_credits_used' => $used,
                'forum_credit_discount' => $quote['forum_credits'],
            ])->save();
            if (TableExists::has('order_adjustments')) {
                $now = now();
                DB::table('order_adjustments')->upsert(
                    [[
                        'order_id' => (int) $order->id,
                        'order_item_id' => 0,
                        'provider' => 'forum_credits',
                        'units' => $used,
                        'amount' => round((float) $quote['forum_credits'], 2),
                        'meta' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]],
                    ['order_id', 'order_item_id', 'provider'],
                    ['units', 'amount', 'meta', 'updated_at'],
                );
            }
            ForumRewards::changeCredit((int) $member->id, -$used, ForumRewards::REDEEM, 'redeem:'.$order->id, (int) $order->id);
        }

        ShopFulfillment::reserve($order);
        $channel = ShopPayments::checkoutChannel($order->payment_method);
        if ($channel && ! $order->paid_at) {
            ShopPayments::pay($order, $channel->name(), $member);
        }
    }

    public static function onCancelled(Order $order): void
    {
        if (! AppModules::hasForum() && ! $order->fulfilled_at && (int) $order->forum_credits_used === 0) {
            return;
        }
        $used = ShopOrderRewards::remainingCredits($order);
        if ($used > 0) {
            ForumRewards::changeCredit((int) $order->customer_id, $used, ForumRewards::REFUND, 'refund:'.$order->id, (int) $order->id);
        }
        ShopFulfillment::revoke($order);
        PaymentSettlement::cancelPending((int) $order->id);
        ShopOrderRewards::clawbackAllExp($order);
    }

    public static function onDelivered(Order $order): void
    {
        if (! AppModules::hasForum() || ! $order->customer_id) {
            return;
        }
        ForumRewards::awardExp((int) $order->customer_id, ShopOrderRewards::orderExp($order), ForumRewards::ORDER, (string) $order->id);
    }
}
