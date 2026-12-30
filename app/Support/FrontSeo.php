<?php

namespace App\Support;

/**
 * 前台 SEO 辅助：canonical / robots / Open Graph 语言码、sitemap 可收录判断。
 */
final class FrontSeo
{
    /** @var list<string> 私有或薄页，不进 sitemap，并默认 noindex */
    private const NOINDEX_ROUTES = [
        'front.cms.search',
        'front.shop.cart',
        'front.shop.checkout',
        'front.shop.checkout.success',
        'front.shop.orders',
        'front.shop.order',
        'front.shop.login',
        'front.shop.register',
        'front.shop.forgot',
        'front.shop.reset',
        'front.shop.account',
        'front.shop.profile',
        'front.shop.addresses',
        'front.shop.favorites',
        'front.shop.points',
        'front.shop.wallet',
        'front.shop.after_sales',
        'front.shop.reviews',
        'front.shop.history',
        'front.shop.coupons',
        'front.shop.group',
        'front.forum.create',
        'front.forum.edit',
        'front.forum.post.edit',
        'front.forum.moderate',
        'front.forum.my.posts',
        'front.forum.my.favorites',
        'front.forum.my.notifications',
        'front.forum.my.purchases',
        'front.forum.my.credits',
        'front.forum.membership',
    ];

    /** @var array<string, string> 前台 locale => og:locale */
    private const OG_LOCALE = [
        'zh_CN' => 'zh_CN',
        'zh_TW' => 'zh_TW',
        'en' => 'en_US',
        'es' => 'es_ES',
        'fr' => 'fr_FR',
        'de' => 'de_DE',
        'ja' => 'ja_JP',
        'ar' => 'ar_SA',
    ];

    public static function canonical(?string $url = null): string
    {
        $url ??= url()->current();
        $parts = parse_url($url);
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return strtok($url, '?') ?: $url;
        }

        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $path = $parts['path'] ?? '/';

        return $parts['scheme'].'://'.$parts['host'].$port.$path;
    }

    /**
     * 自指分页 canonical：第 1 页去掉 page 参数，第 N 页保留 ?page=N。
     * 传入 $resolvedPage 时以钳制后的真实页码为准，避免越界 ?page=999 污染 canonical。
     */
    public static function canonicalWithPage(?int $resolvedPage = null, ?string $url = null): string
    {
        $base = self::canonical($url);
        $page = $resolvedPage ?? (int) request()->query('page', 1);

        return $page > 1 ? $base.'?page='.$page : $base;
    }

    public static function currentRouteName(): ?string
    {
        $name = request()->route()?->getName();

        return is_string($name) ? $name : null;
    }

    public static function shouldIndex(?string $routeName = null): bool
    {
        $routeName ??= self::currentRouteName();
        if ($routeName === null) {
            return true;
        }

        return ! in_array($routeName, self::NOINDEX_ROUTES, true);
    }

    /**
     * 判断当前请求是否携带排序/筛选等重复副本查询参数。
     */
    public static function queryIsNoIndex(): bool
    {
        /** @var list<string> $keys */
        $keys = config('seo.noindex_query_keys', [
            'sort', 'sort_by', 'order', 'order_by', 'filter',
            'price_min', 'price_max', 'q', 'topic', 'keyword',
        ]);

        foreach ($keys as $key) {
            $value = request()->query($key);
            if ($value !== null && $value !== '') {
                return true;
            }
        }

        return false;
    }

    public static function robots(?string $override = null, ?string $routeName = null): string
    {
        if (is_string($override) && $override !== '') {
            return $override;
        }

        if (! self::shouldIndex($routeName) || self::queryIsNoIndex()) {
            return (string) config('seo.robots_noindex', 'noindex, nofollow');
        }

        // 列表第 2 页起不收录，canonical 仍由布局去掉 query，指向第 1 页。
        return self::isPaged() ? 'noindex, follow' : 'index, follow';
    }

    /**
     * 解析 Twitter 站点 handle（支持传入 URL 或 @handle）。
     */
    public static function twitterHandle(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (str_starts_with($value, '@')) {
            return $value;
        }

        $path = parse_url($value, PHP_URL_PATH);
        $handle = is_string($path) ? trim($path, '/') : '';

        return $handle !== '' ? '@'.$handle : null;
    }

    /**
     * 获取 sitemap 指定栏目的默认 changefreq。
     */
    public static function sitemapChangefreq(string $section, string $default = 'weekly'): string
    {
        return (string) config("seo.sitemap.changefreq.{$section}", $default);
    }

    public static function isPaged(): bool
    {
        $page = request()->query('page');

        return is_numeric($page) && (int) $page > 1;
    }

    /** @return list<string> */
    public static function noindexRouteNames(): array
    {
        return self::NOINDEX_ROUTES;
    }

    public static function ogLocale(?string $locale = null): string
    {
        $locale = FrontLocale::normalize($locale ?? app()->getLocale());

        return self::OG_LOCALE[$locale] ?? str_replace('-', '_', FrontLocale::htmlLang($locale));
    }

    /**
     * @return list<string>
     */
    public static function ogLocaleAlternates(?string $current = null): array
    {
        $current = self::ogLocale($current);
        $out = [];

        foreach (FrontLocale::publicCodes() as $code) {
            $og = self::ogLocale($code);
            if ($og !== $current) {
                $out[] = $og;
            }
        }

        return $out;
    }

    /**
     * @param  array<string, string>  $hreflangToUrl
     * @return array<string, string>
     */
    public static function withXDefault(array $hreflangToUrl): array
    {
        $default = FrontLocale::htmlLang(FrontLocale::defaultCode());
        if (isset($hreflangToUrl[$default])) {
            $hreflangToUrl['x-default'] = $hreflangToUrl[$default];
        }

        return $hreflangToUrl;
    }
}
