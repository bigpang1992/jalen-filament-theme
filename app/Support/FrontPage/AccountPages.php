<?php

declare(strict_types=1);

namespace App\Support\FrontPage;

use App\Models\Forum\ForumProfile;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\ShopCouponUsage;
use App\Support\AppModules;
use App\Support\Forum\ForumProfiles;
use App\Support\ShopPasswordReset;
use Closure;

final class AccountPages
{
    /** 视图 => [标题键, 描述键]，描述键缺省时同标题。 */
    private const SHOP = [
        'login' => ['login'],
        'register' => ['register'],
        'reset' => ['reset_new_password', 'reset_email_lead'],
        'account' => ['account'],
        'profile' => ['profile'],
        'addresses' => ['addresses'],
        'favorites' => ['favorites'],
        'points' => ['points', 'points_rule'],
        'wallet' => ['wallet'],
        'coupons' => ['coupons'],
        'after-sales' => ['after_sale'],
        'reviews' => ['review'],
        'history' => ['history'],
        'orders' => ['orders', 'orders_lead'],
    ];

    /** @return array<string, Closure(array<string, mixed>): array<string, mixed>> */
    public static function map(): array
    {
        $map = [];
        foreach (self::SHOP as $view => $keys) {
            $map['front.shop.'.$view] = static fn (array $data): array => self::shop($view, $keys[0], $keys[1] ?? $keys[0], $data);
        }
        $map['front.shop.forgot'] = static fn (array $data): array => self::forgot();
        $map['front.shop.order-show'] = static fn (array $data): array => self::orderShow($data);

        return $map + AccountForum::map();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function shop(string $view, string $title, string $description, array $data): array
    {
        $page = [
            'title' => __('front.shop.'.$title),
            'description' => __('front.shop.'.$description),
        ];

        return $page + match ($view) {
            'coupons' => ['ownedIds' => ShopCouponUsage::query()->where('customer_id', $data['owned'])->pluck('coupon_id')],
            'profile' => ['forumProfile' => self::forumProfile($data['member'])],
            default => [],
        };
    }

    private static function forumProfile(Customer $member): ?ForumProfile
    {
        return AppModules::hasForum() ? ForumProfiles::for($member) : null;
    }

    /** @return array<string, mixed> */
    private static function forgot(): array
    {
        $demoReset = ShopPasswordReset::usesDemoForm();

        return [
            'title' => __('front.shop.forgot'),
            'demoReset' => $demoReset,
            'description' => $demoReset ? __('front.shop.forgot_lead') : __('front.shop.reset_email_lead'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function orderShow(array $data): array
    {
        /** @var Order $order */
        $order = $data['order'];

        return [
            'title' => __('front.shop.order_no').' '.$order->number,
            'description' => __('front.shop.order_ok'),
        ];
    }
}
