<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Support\AppModules;
use App\Support\FrontLocale;

/** 论坛商城演示品牌与数字商品的多语言文案。 */
final class ForumCatalog
{
    public const SITE_NAME = 'Jalen社区';

    public const ANNOUNCEMENT = 'Jalen社区演示站：发帖赚积分，社区好物与数字内容一站购齐。';

    public const CATEGORY = 'forum-digital';

    public const THREAD_PREFIX = 'forum-thread-';

    public const PRODUCTS = ['forum-ebook', 'forum-gift-code', 'forum-vip-month', 'forum-vip-year'];

    public static function siteName(string $stored, string $locale): string
    {
        $known = [self::SITE_NAME, '', 'Jalen', 'Jalen优选', 'Jalen Select', '东华金龙'];
        if (! in_array($stored, $known, true)) {
            return $stored;
        }

        return (string) __('front.forum.brand', [], FrontLocale::normalize($locale));
    }

    public static function announcement(string $stored, string $locale): string
    {
        if ($stored !== '' && $stored !== self::ANNOUNCEMENT) {
            return $stored;
        }

        return (string) __('front.forum.announcement', [], FrontLocale::normalize($locale));
    }

    public static function categoryName(string $slug, ?string $fallback): ?string
    {
        if ($slug !== self::CATEGORY || ! AppModules::hasForum()) {
            return null;
        }

        return self::copy('demo_category', $fallback);
    }

    public static function productName(string $slug, ?string $fallback): ?string
    {
        if (! AppModules::hasForum()) {
            return null;
        }
        if (str_starts_with($slug, self::THREAD_PREFIX)) {
            return (string) $fallback;
        }
        if (! in_array($slug, self::PRODUCTS, true)) {
            return null;
        }

        return self::copy(self::key($slug), $fallback);
    }

    public static function productExcerpt(string $slug, ?string $fallback): ?string
    {
        if (! AppModules::hasForum()) {
            return null;
        }
        if (str_starts_with($slug, self::THREAD_PREFIX)) {
            return (string) $fallback;
        }
        if (! in_array($slug, self::PRODUCTS, true)) {
            return null;
        }

        return self::copy(self::key($slug).'_desc', $fallback);
    }

    /** @return list<string> */
    public static function matchingSlugs(string $term): array
    {
        if (! AppModules::hasForum()) {
            return [];
        }

        return array_values(array_filter(self::PRODUCTS, function (string $slug) use ($term): bool {
            $text = mb_strtolower(__('front.forum.'.self::key($slug)).' '.__('front.forum.'.self::key($slug).'_desc'));

            return str_contains($text, $term);
        }));
    }

    private static function key(string $slug): string
    {
        return 'demo_'.str_replace('-', '_', substr($slug, strlen('forum-')));
    }

    private static function copy(string $key, ?string $fallback): string
    {
        if (FrontLocale::normalize(app()->getLocale()) === 'zh_CN' && filled($fallback)) {
            return (string) $fallback;
        }

        return (string) __('front.forum.'.$key);
    }
}
