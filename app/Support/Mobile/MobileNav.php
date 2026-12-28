<?php

declare(strict_types=1);

namespace App\Support\Mobile;

use App\Models\Cms\CmsProfile;
use App\Support\AppModules;
use App\Support\FrontLocale;
use App\Support\FrontNav;
use App\Support\FrontSkin;
use App\Support\ShopMember;
use App\Support\SiteKind;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;

/** 移动端底部导航、抽屉与页脚入口，与电脑版页头页脚保持同一批链接。 */
final class MobileNav
{
    /** @return list<array{label: string, url: string, icon: string, active: bool, badge: int}> */
    public static function tabs(int $cartCount = 0): array
    {
        $kind = SiteKind::current();

        return match (true) {
            $kind === SiteKind::FORUM_SHOP && AppModules::hasForum() => self::forumTabs($cartCount),
            AppModules::hasStorefront() => self::shopTabs($cartCount),
            AppModules::enabled('cms') => self::cmsTabs(),
            default => self::starterTabs(),
        };
    }

    public static function isRoot(): bool
    {
        return request()->routeIs(
            'front.home', 'front.templates.index', 'front.ai', 'front.docs',
            'front.cms.products', 'front.cms.news', 'front.cms.contact',
            'front.shop.cart', 'front.shop.orders', 'front.shop.account',
            'front.forum.index', 'front.forum.shop',
        );
    }

    public static function searchUrl(): ?string
    {
        return AppModules::enabled('cms') || AppModules::hasStorefront() ? route('front.cms.search') : null;
    }

    /**
     * 电脑版页脚里的补充入口。
     *
     * @param  list<array{label: string, url: string, active: bool}>  $navItems
     * @return list<array{label: string, url: string}>
     */
    public static function moreLinks(array $navItems): array
    {
        $links = match (true) {
            SiteKind::is(SiteKind::STARTER) => [
                [__('front.nav.templates'), route('front.templates.index')],
                [__('front.nav.ai'), route('front.ai')],
                [__('front.footer.docs'), route('front.docs')],
                [__('front.nav.about'), route('front.about')],
            ],
            FrontSkin::usesForumUi() => self::forumMore(),
            AppModules::enabled('cms') => self::cmsMore(),
            SiteKind::is(SiteKind::SHOP) => self::shopMore(),
            default => [],
        };

        $seen = array_fill_keys(array_column($navItems, 'url'), true);
        $out = [];
        foreach ($links as [$label, $url]) {
            if (isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;
            $out[] = ['label' => (string) $label, 'url' => $url];
        }

        return $out;
    }

    /** @return array{tag: string, address: ?string, email: ?string, phone: ?string, copy: string} */
    public static function footer(string $siteName): array
    {
        $corp = FrontSkin::usesCorpUi();
        $mall = FrontSkin::usesMallUi();
        $forum = FrontSkin::usesForumUi();
        $site = $corp || $mall || $forum ? SiteSetting::current() : null;

        return [
            'tag' => (string) match (true) {
                $forum => __('front.forum.portal_lead'),
                SiteKind::is(SiteKind::STARTER) => 'Laravel 12 · Filament 5 · Agent-ready Starter',
                SiteKind::is(SiteKind::SHOP) => __('front.shop.home_lead'),
                default => __('front.cms.home_lead'),
            },
            'address' => $corp ? (CmsProfile::current()->t('address') ?: null) : null,
            'email' => $site?->email ?: null,
            'phone' => $site?->phone ?: null,
            'copy' => $corp || $mall || $forum ? $siteName : (string) __('front.footer.license'),
        ];
    }

    /** @return list<array{0: string, 1: string}> */
    private static function cmsMore(): array
    {
        return [
            [__('front.cms.products'), route('front.cms.products')],
            [__('front.cms.sustainability'), route('front.cms.page', ['slug' => 'sustainability'])],
            [__('front.cms.news'), route('front.cms.news')],
            [__('front.cms.careers'), route('front.cms.page', ['slug' => 'careers'])],
            [__('front.cms.contact'), route('front.cms.contact')],
            [__('front.cms.search'), route('front.cms.search')],
        ];
    }

    /** @return list<array{0: string, 1: string}> */
    private static function shopMore(): array
    {
        return [
            [__('front.shop.all_products'), route('front.cms.products')],
            [__('front.shop.brands'), route('front.shop.brands')],
            [__('front.shop.cart'), route('front.shop.cart')],
            [__('front.shop.seckill'), route('front.shop.seckills')],
            [__('front.shop.orders'), route('front.shop.orders')],
            [__('front.shop.favorites'), self::memberUrl('front.shop.favorites')],
            [__('front.shop.account'), self::memberUrl('front.shop.account')],
            [__('front.shop.about'), route('front.cms.page', ['slug' => 'about'])],
            [__('front.shop.shipping_info'), route('front.cms.page', ['slug' => 'shipping'])],
            [__('front.shop.privacy'), route('front.cms.page', ['slug' => 'privacy'])],
            [__('front.shop.terms'), route('front.cms.page', ['slug' => 'terms'])],
            [__('front.shop.help'), route('front.shop.help')],
        ];
    }

    /** @return list<array{0: string, 1: string}> */
    private static function forumMore(): array
    {
        return [
            [__('front.forum.boards'), route('front.forum.index')],
            [__('front.forum.new_thread'), route('front.forum.create')],
            [__('front.forum.nav_membership'), route('front.forum.membership')],
            [__('front.shop.all_products'), route('front.cms.products')],
            [__('front.shop.cart'), route('front.shop.cart')],
            [__('front.shop.orders'), route('front.shop.orders')],
            [__('front.shop.help'), route('front.shop.help')],
            [__('front.shop.about'), route('front.about')],
            [__('front.shop.privacy'), route('front.cms.page', ['slug' => 'privacy'])],
            [__('front.shop.terms'), route('front.cms.page', ['slug' => 'terms'])],
        ];
    }

    /** @return list<array{label: string, url: string, icon: string, active: bool, badge: int}> */
    private static function starterTabs(): array
    {
        $icons = ['home', 'grid', 'spark', 'info', 'book'];
        $tabs = [];
        foreach (FrontNav::items() as $index => $item) {
            $tabs[] = self::tab($item['label'], $item['url'], $icons[$index] ?? 'grid', $item['active']);
        }

        return $tabs;
    }

    /** @return list<array{label: string, url: string, icon: string, active: bool, badge: int}> */
    private static function cmsTabs(): array
    {
        $request = request();

        return [
            self::tab(__('front.nav.home'), FrontLocale::homeUrl(), 'home', $request->routeIs('front.home')),
            self::tab(__('front.cms.products'), route('front.cms.products'), 'grid', $request->routeIs('front.cms.products*')),
            self::tab(__('front.cms.news'), route('front.cms.news'), 'news', $request->routeIs('front.cms.news*')),
            self::tab(__('front.cms.contact'), route('front.cms.contact'), 'phone', $request->routeIs('front.cms.contact')),
        ];
    }

    /** @return list<array{label: string, url: string, icon: string, active: bool, badge: int}> */
    private static function shopTabs(int $cartCount): array
    {
        $request = request();

        return [
            self::tab(__('front.nav.home'), FrontLocale::homeUrl(), 'home', $request->routeIs('front.home')),
            self::tab(__('front_mobile.tabs.products'), route('front.cms.products'), 'grid', $request->routeIs('front.cms.products*', 'front.shop.brand*')),
            self::tab(__('front.shop.cart'), route('front.shop.cart'), 'cart', $request->routeIs('front.shop.cart'), $cartCount),
            self::tab(__('front_mobile.tabs.orders'), route('front.shop.orders'), 'order', $request->routeIs('front.shop.orders', 'front.shop.order')),
            self::tab(__('front_mobile.tabs.me'), self::memberUrl('front.shop.account'), 'user', self::isAccountRoute()),
        ];
    }

    /** @return list<array{label: string, url: string, icon: string, active: bool, badge: int}> */
    private static function forumTabs(int $cartCount): array
    {
        $request = request();

        return [
            self::tab(__('front.forum.nav_portal'), FrontLocale::homeUrl(), 'home', $request->routeIs('front.home')),
            self::tab(__('front.forum.nav_forum'), route('front.forum.index'), 'chat', $request->routeIs('front.forum.index', 'front.forum.board', 'front.forum.thread', 'front.forum.guide', 'front.forum.tags', 'front.forum.tag')),
            self::tab(__('front_mobile.tabs.post'), route('front.forum.create'), 'plus', $request->routeIs('front.forum.create')),
            self::tab(__('front.forum.nav_shop'), route('front.forum.shop'), 'bag', $request->routeIs('front.forum.shop', 'front.cms.products*', 'front.shop.cart'), $cartCount),
            self::tab(__('front_mobile.tabs.me'), self::memberUrl('front.shop.account'), 'user', self::isAccountRoute() || $request->routeIs('front.forum.my.*')),
        ];
    }

    private static function isAccountRoute(): bool
    {
        return request()->routeIs(
            'front.shop.account', 'front.shop.profile', 'front.shop.addresses', 'front.shop.favorites',
            'front.shop.points', 'front.shop.wallet', 'front.shop.coupons', 'front.shop.after_sales',
            'front.shop.reviews', 'front.shop.history', 'front.shop.login', 'front.shop.register',
        );
    }

    private static function memberUrl(string $route): string
    {
        return route(ShopMember::check() ? $route : 'front.shop.login');
    }

    /** @return array{label: string, url: string, icon: string, active: bool, badge: int} */
    private static function tab(string $label, string $url, string $icon, bool $active, int $badge = 0): array
    {
        return ['label' => $label, 'url' => $url, 'icon' => $icon, 'active' => $active, 'badge' => $badge];
    }
}
