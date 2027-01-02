<?php

declare(strict_types=1);

namespace App\Support\FrontPage;

use App\Support\AppModules;
use App\Support\Distribution\DistributionSettings;
use App\Support\Forum\ForumNav;

final class AccountNav
{
    private const SHOP = [
        'front.shop.account' => 'account',
        'front.shop.orders' => 'orders',
        'front.shop.profile' => 'profile',
        'front.shop.addresses' => 'addresses',
        'front.shop.favorites' => 'favorites',
        'front.shop.points' => 'points',
        'front.shop.wallet' => 'wallet',
        'front.shop.coupons' => 'coupons',
        'front.shop.after_sales' => 'after_sale',
        'front.shop.reviews' => 'review',
        'front.shop.history' => 'history',
    ];

    private const FORUM = [
        'front.forum.my.posts' => 'my_posts',
        'front.forum.my.favorites' => 'my_favorites',
        'front.forum.my.notifications' => 'notifications',
        'front.forum.my.purchases' => 'my_purchases',
        'front.forum.membership' => 'nav_membership',
        'front.forum.my.credits' => 'credits',
    ];

    /** @return list<array{route: string, label: string, match: list<string>}> */
    public static function items(): array
    {
        $items = [];
        foreach (self::SHOP as $route => $key) {
            $match = $route === 'front.shop.orders' ? [$route, 'front.shop.order'] : [$route];
            $items[] = ['route' => $route, 'label' => (string) __('front.shop.'.$key), 'match' => $match];
        }
        if (AppModules::hasForum()) {
            array_splice($items, 1, 0, self::forumItems());
        }
        if (DistributionSettings::isEnabled()) {
            $items[] = [
                'route' => 'front.shop.distribution',
                'label' => (string) __('distribution.front.nav'),
                'match' => ['front.shop.distribution', 'front.shop.distribution.withdraw', 'front.shop.distribution.tax', 'front.shop.distribution.agree', 'front.shop.distribution.apply'],
            ];
        }

        return $items;
    }

    /** @param  array{route: string, label: string, match: list<string>}  $item */
    public static function isActive(array $item): bool
    {
        return in_array(request()->route()?->getName(), $item['match'], true);
    }

    /** @return list<array{route: string, label: string, match: list<string>}> */
    private static function forumItems(): array
    {
        $items = [];
        foreach (self::FORUM as $route => $key) {
            $items[] = ['route' => $route, 'label' => (string) __('front.forum.'.$key), 'match' => [$route]];
        }
        foreach (ForumNav::account() as $route => $label) {
            $items[] = ['route' => $route, 'label' => $label, 'match' => [$route, $route.'.show']];
        }

        return $items;
    }
}
