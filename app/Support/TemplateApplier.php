<?php

namespace App\Support;

use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsCase;
use App\Models\Cms\CmsChannel;
use App\Models\Cms\CmsLink;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProduct;
use App\Models\Cms\CmsProductCategory;
use App\Models\Cms\CmsProfile;
use App\Models\Landing\LandingPage;
use Database\Seeders\ShopSiteSeeder;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;

/**
 * 把当前站点类型的模板写入真实 CMS / 落地页内容，后台仍可继续改。
 */
final class TemplateApplier
{
    /** @var list<string> */
    private const LOCALES = ['zh_CN', 'zh_TW', 'en', 'es', 'fr', 'de', 'ja'];

    public static function apply(string $slug): void
    {
        $kind = SiteKind::current();
        if ($kind === SiteKind::OFFICIAL) {
            self::applyOfficial($slug);

            return;
        }
        if ($kind === SiteKind::LANDING) {
            self::applyLanding($slug);
        }
        if ($kind === SiteKind::SHOP && class_exists(ShopSiteSeeder::class)) {
            (new ShopSiteSeeder)->run();
        }
        if ($kind === SiteKind::FORUM_SHOP) {
            SiteSeeder::seedForCurrentKind();
        }
    }

    private static function applyOfficial(string $slug): void
    {
        if (! Schema::hasTable('cms_pages')) {
            return;
        }

        $byLocale = self::localized($slug);
        $zh = $byLocale['zh_CN']['content'] ?? null;
        if (! is_array($zh)) {
            return;
        }

        self::writeSite($zh);
        self::writeProfile($zh, $byLocale);
        self::writeChannels($zh, $byLocale);
        self::writePages($zh, $byLocale);
        self::writeArticles($zh, $byLocale);
        self::writeCases($zh, $byLocale);
        self::writeProductCategories($zh, $byLocale);
        self::writeProducts($zh, $byLocale);
        if ($slug === 'official-corp') {
            self::retireCorpLegacy();
        }
    }

    private static function applyLanding(string $slug): void
    {
        if (! Schema::hasTable('landing_pages')) {
            return;
        }

        $byLocale = self::localized($slug);
        $zh = $byLocale['zh_CN']['content'] ?? null;
        if (! is_array($zh)) {
            return;
        }

        $home = self::landingHome();
        if ($home) {
            self::writeLandingPage($home, $slug, $zh, $byLocale, true);
        }

        $companion = (string) ($zh['landing_slug'] ?? '');
        if ($companion !== '') {
            $page = LandingPage::query()->where('slug', $companion)->first();
            if ($page && (! $home || (int) $page->id !== (int) $home->id)) {
                self::writeLandingPage($page, $slug, $zh, $byLocale, false);
            }
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function localized(string $slug): array
    {
        $previous = app()->getLocale();
        $out = [];

        foreach (self::LOCALES as $locale) {
            app()->setLocale($locale);
            $row = FrontTemplates::find($slug);
            if (is_array($row)) {
                $out[$locale] = $row;
            }
        }

        app()->setLocale($previous);

        return $out;
    }

    /**
     * @param  array<string, mixed>  $zh
     */
    private static function writeSite(array $zh): void
    {
        $src = is_array($zh['site'] ?? null) ? $zh['site'] : [];
        if ($src === []) {
            return;
        }

        $site = SiteSetting::query()->first() ?? new SiteSetting();
        foreach (['site_name', 'phone', 'email', 'contact_note'] as $field) {
            if (isset($src[$field]) && is_string($src[$field]) && $src[$field] !== '') {
                $site->{$field} = $src[$field];
            }
        }
        $site->save();
        SiteSetting::current();
    }

    /**
     * @param  array<string, mixed>  $zh
     * @param  array<string, array<string, mixed>>  $byLocale
     */
    private static function writeProfile(array $zh, array $byLocale): void
    {
        if (! Schema::hasTable('cms_profiles')) {
            return;
        }

        $profile = CmsProfile::query()->first() ?? new CmsProfile();
        $src = is_array($zh['profile'] ?? null) ? $zh['profile'] : [];
        $profile->about_lead = (string) ($src['about_lead'] ?? $profile->about_lead);
        $profile->address = (string) ($src['address'] ?? $profile->address);
        $profile->hours = (string) ($src['hours'] ?? $profile->hours);
        if (isset($src['stats']) && is_array($src['stats'])) {
            $profile->stats = $src['stats'];
        }
        $profile->i18n = self::localeMap($byLocale, static function (array $row): array {
            $src = is_array($row['content']['profile'] ?? null) ? $row['content']['profile'] : [];
            $payload = [
                'about_lead' => (string) ($src['about_lead'] ?? ''),
                'address' => (string) ($src['address'] ?? ''),
                'hours' => (string) ($src['hours'] ?? ''),
            ];
            if (isset($src['stats']) && is_array($src['stats'])) {
                $payload['stats'] = $src['stats'];
            }

            return $payload;
        });
        $profile->save();
        CmsProfile::current();
    }

    /**
     * @param  array<string, mixed>  $zh
     * @param  array<string, array<string, mixed>>  $byLocale
     */
    private static function writeChannels(array $zh, array $byLocale): void
    {
        if (! Schema::hasTable('cms_channels')) {
            return;
        }

        $titles = is_array($zh['channels'] ?? null) ? $zh['channels'] : [];
        if (! isset($titles['products']) || ! is_string($titles['products']) || $titles['products'] === '') {
            $titles['products'] = '产品';
        }

        foreach ($titles as $channelSlug => $title) {
            if (! is_string($channelSlug) || ! is_string($title) || $title === '') {
                continue;
            }
            $channel = CmsChannel::query()->where('slug', $channelSlug)->first();
            $meta = self::channelMeta($channelSlug);
            if (! $channel) {
                $channel = new CmsChannel();
                $channel->slug = $channelSlug;
            }
            $channel->type = $meta['type'];
            $channel->target = $meta['target'];
            $channel->sort = $meta['sort'];
            $channel->is_visible = true;
            $channel->title = $title;
            $channel->i18n = self::localeMap($byLocale, static function (array $row) use ($channelSlug): array {
                $map = is_array($row['content']['channels'] ?? null) ? $row['content']['channels'] : [];

                return ['title' => (string) ($map[$channelSlug] ?? '')];
            });
            $channel->save();
        }

        if (! isset($titles['cases'])) {
            CmsChannel::query()->where('slug', 'cases')->update(['is_visible' => false, 'sort' => 90]);
        }
        if (! isset($titles['sustainability'])) {
            CmsChannel::query()->where('slug', 'sustainability')->update(['is_visible' => false]);
        }
    }

    /**
     * @return array{type: string, target: ?string, sort: int}
     */
    private static function channelMeta(string $slug): array
    {
        return match ($slug) {
            'home' => ['type' => 'home', 'target' => null, 'sort' => 1],
            'about' => ['type' => 'page', 'target' => 'about', 'sort' => 2],
            'products' => ['type' => 'products', 'target' => null, 'sort' => 3],
            'sustainability' => ['type' => 'page', 'target' => 'sustainability', 'sort' => 4],
            'news' => ['type' => 'news', 'target' => null, 'sort' => 5],
            'cases' => ['type' => 'cases', 'target' => null, 'sort' => 6],
            'contact' => ['type' => 'contact', 'target' => null, 'sort' => 7],
            default => ['type' => 'page', 'target' => $slug, 'sort' => 99],
        };
    }

    /**
     * @param  array<string, mixed>  $zh
     * @param  array<string, array<string, mixed>>  $byLocale
     */
    private static function writePages(array $zh, array $byLocale): void
    {
        $pages = is_array($zh['pages'] ?? null) ? $zh['pages'] : [];
        foreach ($pages as $pageSlug => $fields) {
            if (! is_string($pageSlug) || ! is_array($fields)) {
                continue;
            }
            $page = CmsPage::query()->firstOrNew(['slug' => $pageSlug]);
            if (! $page->exists) {
                $page->kind = $pageSlug === 'home' ? 'home' : ($pageSlug === 'about' ? 'about' : 'custom');
                $page->sort = $pageSlug === 'home' ? 1 : ($pageSlug === 'about' ? 2 : 3);
                $page->published_at = now();
            }
            foreach (['title', 'excerpt', 'body', 'seo_title', 'seo_description'] as $field) {
                if (isset($fields[$field]) && is_string($fields[$field])) {
                    $page->{$field} = $fields[$field];
                }
            }
            $page->i18n = self::localeMap($byLocale, static function (array $row) use ($pageSlug): array {
                $src = is_array($row['content']['pages'][$pageSlug] ?? null) ? $row['content']['pages'][$pageSlug] : [];

                return [
                    'title' => (string) ($src['title'] ?? ''),
                    'excerpt' => (string) ($src['excerpt'] ?? ''),
                    'body' => (string) ($src['body'] ?? ''),
                    'seo_title' => (string) ($src['seo_title'] ?? ''),
                    'seo_description' => (string) ($src['seo_description'] ?? ''),
                ];
            });
            $page->status = 'published';
            $page->save();
        }
    }

    /**
     * @param  array<string, mixed>  $zh
     * @param  array<string, array<string, mixed>>  $byLocale
     */
    private static function writeArticles(array $zh, array $byLocale): void
    {
        if (! Schema::hasTable('cms_articles')) {
            return;
        }

        $articles = is_array($zh['articles'] ?? null) ? $zh['articles'] : [];
        foreach ($articles as $articleSlug => $fields) {
            if (! is_string($articleSlug) || ! is_array($fields)) {
                continue;
            }
            $article = CmsArticle::query()->firstOrNew(['slug' => $articleSlug]);
            if (! $article->exists) {
                $article->sort = 1;
                $article->published_at = now();
            }
            foreach (['title', 'category', 'excerpt', 'body'] as $field) {
                if (isset($fields[$field]) && is_string($fields[$field])) {
                    $article->{$field} = $fields[$field];
                }
            }
            $article->i18n = self::localeMap($byLocale, static function (array $row) use ($articleSlug): array {
                $src = is_array($row['content']['articles'][$articleSlug] ?? null) ? $row['content']['articles'][$articleSlug] : [];

                return [
                    'title' => (string) ($src['title'] ?? ''),
                    'category' => (string) ($src['category'] ?? ''),
                    'excerpt' => (string) ($src['excerpt'] ?? ''),
                    'body' => (string) ($src['body'] ?? ''),
                ];
            });
            $article->status = 'published';
            $article->save();
        }
    }

    /**
     * @param  array<string, mixed>  $zh
     * @param  array<string, array<string, mixed>>  $byLocale
     */
    private static function writeCases(array $zh, array $byLocale): void
    {
        if (! Schema::hasTable('cms_cases')) {
            return;
        }

        $cases = is_array($zh['cases'] ?? null) ? $zh['cases'] : [];
        foreach ($cases as $caseSlug => $fields) {
            if (! is_string($caseSlug) || ! is_array($fields)) {
                continue;
            }
            $case = CmsCase::query()->firstOrNew(['slug' => $caseSlug]);
            if (! $case->exists) {
                $case->sort = 1;
                $case->published_at = now();
            }
            foreach (['title', 'client', 'excerpt', 'body'] as $field) {
                if (isset($fields[$field]) && is_string($fields[$field])) {
                    $case->{$field} = $fields[$field];
                }
            }
            $case->i18n = self::localeMap($byLocale, static function (array $row) use ($caseSlug): array {
                $src = is_array($row['content']['cases'][$caseSlug] ?? null) ? $row['content']['cases'][$caseSlug] : [];

                return [
                    'title' => (string) ($src['title'] ?? ''),
                    'client' => (string) ($src['client'] ?? ''),
                    'excerpt' => (string) ($src['excerpt'] ?? ''),
                    'body' => (string) ($src['body'] ?? ''),
                ];
            });
            $case->status = 'published';
            $case->save();
        }
    }

    /**
     * @param  array<string, mixed>  $zh
     * @param  array<string, array<string, mixed>>  $byLocale
     */
    private static function writeProductCategories(array $zh, array $byLocale): void
    {
        if (! Schema::hasTable('cms_product_categories')) {
            return;
        }

        $rows = is_array($zh['product_categories'] ?? null) ? $zh['product_categories'] : [];
        $sort = 1;
        foreach ($rows as $categorySlug => $fields) {
            if (! is_string($categorySlug) || ! is_array($fields)) {
                continue;
            }
            $category = CmsProductCategory::query()->firstOrNew(['slug' => $categorySlug]);
            $category->title = (string) ($fields['title'] ?? $category->title ?: $categorySlug);
            $category->excerpt = (string) ($fields['excerpt'] ?? $category->excerpt);
            $category->sort = $sort;
            $category->is_visible = true;
            $category->i18n = self::localeMap($byLocale, static function (array $row) use ($categorySlug): array {
                $src = is_array($row['content']['product_categories'][$categorySlug] ?? null)
                    ? $row['content']['product_categories'][$categorySlug]
                    : [];

                return [
                    'title' => (string) ($src['title'] ?? ''),
                    'excerpt' => (string) ($src['excerpt'] ?? ''),
                ];
            });
            $category->save();
            $sort++;
        }

        $written = array_keys(array_filter($rows, static fn ($fields, $slug): bool => is_string($slug) && is_array($fields), ARRAY_FILTER_USE_BOTH));
        if ($written !== []) {
            CmsProductCategory::query()->whereNotIn('slug', $written)->update(['is_visible' => false]);
        }
    }

    /**
     * @param  array<string, mixed>  $zh
     * @param  array<string, array<string, mixed>>  $byLocale
     */
    private static function writeProducts(array $zh, array $byLocale): void
    {
        if (! Schema::hasTable('cms_products')) {
            return;
        }

        $rows = is_array($zh['products'] ?? null) ? $zh['products'] : [];
        $sort = 1;
        foreach ($rows as $productSlug => $fields) {
            if (! is_string($productSlug) || ! is_array($fields)) {
                continue;
            }
            $product = CmsProduct::query()->firstOrNew(['slug' => $productSlug]);
            foreach (['title', 'excerpt', 'body', 'specs', 'seo_title', 'seo_description'] as $field) {
                if (isset($fields[$field]) && is_string($fields[$field])) {
                    $product->{$field} = $fields[$field];
                }
            }
            $categorySlug = (string) ($fields['category'] ?? '');
            if ($categorySlug !== '' && Schema::hasTable('cms_product_categories')) {
                $product->category_id = CmsProductCategory::query()->where('slug', $categorySlug)->value('id');
            }
            $product->status = 'published';
            $product->published_at = $product->published_at ?: now();
            $product->sort = $product->sort ?: $sort;
            $product->is_featured = array_key_exists('is_featured', $fields)
                ? (bool) $fields['is_featured']
                : $sort <= 2;
            $product->seo_title = $product->seo_title ?: $product->title;
            $product->seo_description = $product->seo_description ?: $product->excerpt;
            $product->i18n = self::localeMap($byLocale, static function (array $row) use ($productSlug): array {
                $src = is_array($row['content']['products'][$productSlug] ?? null)
                    ? $row['content']['products'][$productSlug]
                    : [];

                return [
                    'title' => (string) ($src['title'] ?? ''),
                    'excerpt' => (string) ($src['excerpt'] ?? ''),
                    'body' => (string) ($src['body'] ?? ''),
                    'specs' => (string) ($src['specs'] ?? ''),
                    'seo_title' => (string) ($src['seo_title'] ?? ($src['title'] ?? '')),
                    'seo_description' => (string) ($src['seo_description'] ?? ($src['excerpt'] ?? '')),
                ];
            });
            $product->save();
            $sort++;
        }

        $written = array_keys(array_filter($rows, static fn ($fields, $slug): bool => is_string($slug) && is_array($fields), ARRAY_FILTER_USE_BOTH));
        if ($written !== []) {
            CmsProduct::query()->whereNotIn('slug', $written)->update(['status' => 'draft']);
        }
    }

    private static function retireCorpLegacy(): void
    {
        if (Schema::hasTable('cms_articles')) {
            CmsArticle::query()->whereIn('slug', ['open-day', 'channels-live', 'cases-open'])->update(['status' => 'draft']);
        }
        if (Schema::hasTable('cms_channels')) {
            CmsChannel::query()->where('slug', 'cases')->update(['is_visible' => false, 'sort' => 90]);
        }
        if (Schema::hasTable('cms_links')) {
            CmsLink::query()->whereIn('title', ['合作伙伴示例', '行业资讯示例'])->update(['is_visible' => false]);
        }
    }

    /**
     * @param  array<string, mixed>  $zh
     * @param  array<string, array<string, mixed>>  $byLocale
     */
    private static function writeLandingPage(
        LandingPage $page,
        string $skin,
        array $zh,
        array $byLocale,
        bool $renameHome,
    ): void {
        $page->skin = $skin;
        if ($renameHome && isset($zh['title']) && is_string($zh['title']) && $zh['title'] !== '') {
            $page->title = $zh['title'];
            $page->seo_title = $zh['title'];
        }
        $hero = is_array($zh['hero'] ?? null) ? $zh['hero'] : [];
        $page->seo_description = (string) ($hero['lead'] ?? $page->seo_description);
        $page->blocks = LandingDemo::enrich(self::landingBlocks($zh), $skin);
        $page->i18n = self::localeMap($byLocale, static function (array $row) use ($renameHome, $skin): array {
            $src = is_array($row['content'] ?? null) ? $row['content'] : [];
            $hero = is_array($src['hero'] ?? null) ? $src['hero'] : [];
            $payload = [
                'blocks' => LandingDemo::enrich(self::landingBlocks($src), $skin),
                'seo_description' => (string) ($hero['lead'] ?? ''),
            ];
            if ($renameHome && isset($src['title']) && is_string($src['title']) && $src['title'] !== '') {
                $payload['title'] = $src['title'];
                $payload['seo_title'] = $src['title'];
            }

            return $payload;
        });
        $page->status = 'published';
        $page->save();
    }

    /**
     * @param  array<string, mixed>  $src
     * @return array<string, mixed>
     */
    private static function landingBlocks(array $src): array
    {
        $blocks = [
            'hero' => is_array($src['hero'] ?? null) ? $src['hero'] : [],
            'features_title' => (string) ($src['features_title'] ?? ''),
            'features' => is_array($src['features'] ?? null) ? $src['features'] : [],
            'form' => [
                'enabled' => true,
                'title' => (string) ($src['form_title'] ?? ''),
            ],
            'cta' => [
                'band' => (string) ($src['cta_band'] ?? ''),
                'button' => (string) ($src['cta_button'] ?? ''),
            ],
        ];

        foreach (['stats', 'process_title', 'process', 'cases_title', 'cases', 'faq_title', 'faq', 'gallery_title', 'gallery'] as $key) {
            if (isset($src[$key])) {
                $blocks[$key] = $src[$key];
            }
        }

        return $blocks;
    }

    private static function landingHome(): ?LandingPage
    {
        $id = SiteRuntime::landingHomeId();
        if ($id) {
            $page = LandingPage::query()->find($id);
            if ($page) {
                return $page;
            }
        }

        return LandingPage::query()->where('is_home', true)->first()
            ?? LandingPage::query()->orderBy('id')->first();
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLocale
     * @param  callable(array<string, mixed>): array<string, mixed>  $extract
     * @return array<string, array<string, mixed>>
     */
    private static function localeMap(array $byLocale, callable $extract): array
    {
        $map = [];
        foreach (self::LOCALES as $locale) {
            if (! isset($byLocale[$locale])) {
                continue;
            }
            $map[$locale] = $extract($byLocale[$locale]);
        }

        return $map;
    }
}
