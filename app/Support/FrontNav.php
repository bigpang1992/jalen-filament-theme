<?php

namespace App\Support;

use App\Models\Cms\CmsChannel;

final class FrontNav
{
    /**
     * @return list<array{label: string, url: string, active: bool}>
     */
    public static function items(): array
    {
        return self::resolveItems();
    }

    /**
     * @return list<array{label: string, url: string, active: bool}>
     */
    private static function resolveItems(): array
    {
        $kind = SiteKind::current();

        if ($kind === SiteKind::FORUM_SHOP && AppModules::hasForum()) {
            return self::forumShopItems();
        }

        if ($kind === SiteKind::SHOP && AppModules::enabled('shop')) {
            return self::shopItems();
        }

        if ($kind === SiteKind::OFFICIAL || ($kind === SiteKind::LANDING && AppModules::enabled('cms'))) {
            $cms = self::cmsItems();
            if ($cms !== []) {
                return $cms;
            }
        }

        return self::starterItems();
    }

    /**
     * @return list<array{label: string, url: string, active: bool}>
     */
    private static function starterItems(): array
    {
        return [
            ['label' => __('front.nav.home'), 'url' => FrontLocale::homeUrl(), 'active' => request()->routeIs('front.home')],
            ['label' => __('front.nav.templates'), 'url' => route('front.templates.index'), 'active' => request()->routeIs('front.templates.*')],
            ['label' => __('front.nav.ai'), 'url' => route('front.ai'), 'active' => request()->routeIs('front.ai')],
            ['label' => __('front.nav.about'), 'url' => route('front.about'), 'active' => request()->routeIs('front.about')],
            ['label' => __('front.nav.docs'), 'url' => route('front.docs'), 'active' => request()->routeIs('front.docs')],
        ];
    }

    /**
     * @return list<array{label: string, url: string, active: bool}>
     */
    private static function forumShopItems(): array
    {
        $request = request();

        return [
            ['label' => __('front.forum.nav_portal'), 'url' => FrontLocale::homeUrl(), 'active' => $request->routeIs('front.home')],
            ['label' => __('front.forum.nav_forum'), 'url' => route('front.forum.index'), 'active' => $request->routeIs('front.forum.index', 'front.forum.board', 'front.forum.thread', 'front.forum.create')],
            ['label' => __('front.forum.nav_shop'), 'url' => route('front.forum.shop'), 'active' => $request->routeIs('front.forum.shop', 'front.cms.products*', 'front.shop.*')],
            ['label' => __('front.forum.nav_membership'), 'url' => route('front.forum.membership'), 'active' => $request->routeIs('front.forum.membership')],
        ];
    }

    /**
     * @return list<array{label: string, url: string, active: bool}>
     */
    public static function shopItems(): array
    {
        return [
            ['label' => __('front.nav.home'), 'url' => FrontLocale::homeUrl(), 'active' => request()->routeIs('front.home')],
            ['label' => __('front.shop.all_products'), 'url' => route('front.cms.products'), 'active' => request()->routeIs('front.cms.products') && ! request()->filled('sort')],
            ['label' => __('front.shop.hot'), 'url' => route('front.cms.products', ['sort' => 'hot']), 'active' => request()->query('sort') === 'hot'],
            ['label' => __('front.shop.newest'), 'url' => route('front.cms.products', ['sort' => 'new']), 'active' => request()->query('sort') === 'new'],
            ['label' => __('front.shop.pick'), 'url' => route('front.cms.products', ['sort' => 'pick']), 'active' => request()->query('sort') === 'pick'],
            ['label' => __('front.shop.seckill'), 'url' => route('front.shop.seckills'), 'active' => request()->routeIs('front.shop.seckills')],
            ['label' => __('front.shop.group'), 'url' => route('front.shop.groups'), 'active' => request()->routeIs('front.shop.groups*')],
            ['label' => __('front.shop.coupon_center'), 'url' => route('front.shop.coupon_center'), 'active' => request()->routeIs('front.shop.coupon_center')],
            ['label' => __('front.shop.news'), 'url' => route('front.cms.news'), 'active' => request()->routeIs('front.cms.news*')],
            ['label' => __('front.shop.brands'), 'url' => route('front.shop.brands'), 'active' => request()->routeIs('front.shop.brands', 'front.shop.brand')],
            ['label' => __('front.shop.help'), 'url' => route('front.shop.help'), 'active' => request()->routeIs('front.shop.help*')],
        ];
    }

    /**
     * @return list<array{label: string, url: string, active: bool}>
     */
    private static function cmsItems(): array
    {
        if (! TableExists::has('cms_channels')) {
            return self::cmsFallback();
        }

        $channels = CmsChannel::query()->visible()->get();
        if ($channels->isEmpty()) {
            return self::cmsFallback();
        }

        $items = [];
        $seen = [];
        foreach ($channels as $channel) {
            $url = self::channelUrl($channel->type, (string) $channel->target, (string) $channel->slug);
            if ($url === null || isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;
            $items[] = [
                'label' => (string) $channel->t('title'),
                'url' => $url,
                'active' => url()->current() === $url,
            ];
        }

        return $items !== [] ? $items : self::cmsFallback();
    }

    /**
     * @return list<array{label: string, url: string, active: bool}>
     */
    private static function cmsFallback(): array
    {
        return [
            ['label' => __('front.nav.home'), 'url' => FrontLocale::homeUrl(), 'active' => request()->routeIs('front.home')],
            ['label' => __('front.cms.about_nav'), 'url' => route('front.about'), 'active' => request()->routeIs('front.about')],
            ['label' => __('front.cms.products'), 'url' => route('front.cms.products'), 'active' => request()->routeIs('front.cms.products*')],
            ['label' => __('front.cms.sustainability'), 'url' => route('front.cms.page', ['slug' => 'sustainability']), 'active' => request()->routeIs('front.cms.page') && request()->route('slug') === 'sustainability'],
            ['label' => __('front.cms.news'), 'url' => route('front.cms.news'), 'active' => request()->routeIs('front.cms.news*')],
            ['label' => __('front.cms.careers'), 'url' => route('front.cms.page', ['slug' => 'careers']), 'active' => request()->routeIs('front.cms.page') && request()->route('slug') === 'careers'],
            ['label' => __('front.cms.contact'), 'url' => route('front.cms.contact'), 'active' => request()->routeIs('front.cms.contact')],
        ];
    }

    private static function channelUrl(string $type, string $target, string $slug): ?string
    {
        return match ($type) {
            'home' => FrontLocale::homeUrl(),
            'news' => route('front.cms.news'),
            'products' => route('front.cms.products'),
            'cases' => route('front.cms.cases'),
            'contact' => route('front.cms.contact'),
            'page' => $slug === 'about' || $target === 'about'
                ? route('front.about')
                : route('front.cms.page', ['slug' => $target !== '' ? $target : $slug]),
            'custom' => $target !== '' ? $target : route('front.cms.page', ['slug' => $slug]),
            default => route('front.cms.page', ['slug' => $slug]),
        };
    }
}
