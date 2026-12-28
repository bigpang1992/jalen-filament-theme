<?php

declare(strict_types=1);

namespace App\Support\Mobile;

use App\Support\AppModules;
use App\Support\FrontSkin;

/** 按页面挑选移动端资源。新增页面目录时在 AREAS 登记。 */
final class MobileAssets
{
    private const AREAS = [
        'cms.' => 'cms',
        'landing.' => 'landing',
        'shop.' => 'shop',
        'forum.' => 'forum',
    ];

    private const SHOP_ACCOUNT = [
        'login', 'register', 'forgot', 'reset', 'account', 'profile', 'addresses', 'favorites',
        'points', 'wallet', 'coupons', 'after-sales', 'reviews', 'history', 'orders', 'order-show',
        'checkout-success',
    ];

    private const FORUM_ACCOUNT = [
        'my.posts', 'my.favorites', 'my.notifications', 'my.purchases', 'my.credits',
        'commerce.earnings', 'content.drafts', 'play.my-props',
        'social.messages', 'social.conversation', 'social.relations', 'social.settings',
    ];

    /** @return list<string> */
    public static function styles(string $page): array
    {
        return array_map(
            static fn (string $area): string => 'css/front-mobile-'.$area.'.css',
            self::areas($page),
        );
    }

    /** @return list<string> */
    public static function scripts(string $page): array
    {
        $areas = self::areas($page);
        $scripts = ['js/front-mobile.js'];
        if (in_array('shop', $areas, true)) {
            $scripts[] = 'js/front-mobile-shop.js';
        }
        if (in_array('forum', $areas, true)) {
            $scripts[] = 'js/front-forum.js';
            $scripts[] = 'js/front-mobile-forum.js';
        }

        return $scripts;
    }

    public static function skin(): string
    {
        return match (true) {
            FrontSkin::usesForumUi() => 'forum',
            FrontSkin::usesMallUi() => 'mall',
            FrontSkin::usesCorpUi() => 'corp',
            AppModules::enabled('landing') => 'landing',
            AppModules::enabled('cms') => 'cms',
            default => 'starter',
        };
    }

    /** @return list<string> */
    private static function areas(string $page): array
    {
        $area = 'starter';
        $rest = $page;
        foreach (self::AREAS as $prefix => $name) {
            if (str_starts_with($page, $prefix)) {
                [$area, $rest] = [$name, substr($page, strlen($prefix))];
                break;
            }
        }

        $areas = [$area];
        if ($area === 'shop' && in_array($rest, self::SHOP_ACCOUNT, true)) {
            $areas[] = 'account';
        }
        if ($area === 'forum' && in_array($rest, self::FORUM_ACCOUNT, true)) {
            $areas[] = 'account';
        }
        if ($area === 'shop' && AppModules::hasForum()) {
            $areas[] = 'forum';
        }

        return $areas;
    }
}
