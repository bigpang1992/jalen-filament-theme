<?php

declare(strict_types=1);

namespace App\Support\FrontPage;

use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsCase;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProduct;
use App\Models\Cms\CmsProductCategory;
use App\Models\Cms\CmsProfile;
use App\Support\FrontJsonLd;
use App\Support\FrontLocale;
use App\Support\FrontSkin;
use App\Support\OfficialPlaceholder;
use Closure;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;

final class ContentCmsPages
{
    /** @return array<string, Closure(array<string, mixed>): array<string, mixed>> */
    public static function map(): array
    {
        return [
            'front.cms.home' => static fn (array $data): array => self::home($data),
            'front.cms.page' => static fn (array $data): array => self::page($data),
            'front.cms.products-index' => static fn (array $data): array => self::productsIndex($data),
            'front.cms.product-show' => static fn (array $data): array => self::productShow($data),
            'front.cms.news-index' => static fn (array $data): array => self::listing('news'),
            'front.cms.news-show' => static fn (array $data): array => self::newsShow($data),
            'front.cms.cases-index' => static fn (array $data): array => self::listing('cases'),
            'front.cms.case-show' => static fn (array $data): array => self::detail($data['case']),
            'front.cms.contact' => static fn (array $data): array => self::contact($data),
            'front.cms.search' => static fn (array $data): array => self::search(),
        ];
    }

    public static function searchUrl(string $group, CmsPage|CmsProduct|CmsArticle|CmsCase $row): string
    {
        return match (true) {
            $row instanceof CmsPage => self::pageUrl($row),
            $group === 'articles' => route('front.cms.news.show', ['slug' => $row->slug]),
            $group === 'products' => route('front.cms.products.show', ['slug' => $row->slug]),
            default => route('front.cms.cases.show', ['slug' => $row->slug]),
        };
    }

    public static function telHref(?string $phone): ?string
    {
        $digits = (string) preg_replace('/[^0-9+]/', '', (string) $phone);

        return preg_match('/[0-9]/', $digits) === 1 ? 'tel:'.$digits : null;
    }

    public static function mailHref(?string $email): ?string
    {
        $email = trim((string) $email);

        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? 'mailto:'.$email : null;
    }

    private static function pageUrl(CmsPage $row): string
    {
        if ($row->slug === 'home' || $row->kind === 'home') {
            return FrontLocale::homeUrl();
        }
        if ($row->slug === 'about' || $row->kind === 'about') {
            return route('front.about');
        }

        return route('front.cms.page', ['slug' => $row->slug]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function home(array $data): array
    {
        /** @var CmsPage|null $page */
        $page = $data['page'];
        /** @var CmsProfile|null $profile */
        $profile = $data['profile'];
        $articles = $data['articles'] ?? collect();

        return [
            'title' => $page?->t('seo_title') ?: ($page?->t('title') ?: __('front.home.title')),
            'description' => $page?->t('seo_description') ?: ($page?->t('excerpt') ?: __('front.meta.home_description')),
            'skin' => $data['skin'] ?? null,
            'stats' => $profile?->statItems() ?? [],
            'corpUi' => FrontSkin::usesCorpUi(),
            'articles' => $articles,
            'newsFeature' => $articles->get(0),
            'newsGold' => $articles->get(1),
            'newsRest' => $articles->slice(2),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function page(array $data): array
    {
        /** @var CmsPage $page */
        $page = $data['page'];

        return self::detail($page) + [
            'isAbout' => $page->kind === 'about' || $page->slug === 'about',
            'isCareers' => $page->slug === 'careers',
            'certs' => $data['certs'] ?? [],
            'timeline' => $data['timeline'] ?? [],
            'jobs' => $data['jobs'] ?? [],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function productsIndex(array $data): array
    {
        /** @var CmsProductCategory|null $category */
        $category = $data['category'];
        $crumbs = [['label' => __('front.cms.products'), 'url' => route('front.cms.products')]];
        if ($category) {
            $crumbs[] = ['label' => $category->t('title')];
        }

        return [
            'title' => $category?->t('title') ?: __('front.cms.products'),
            'description' => $category?->t('excerpt') ?: __('front.cms.products_lead'),
            'corpUi' => FrontSkin::usesCorpUi(),
            'bannerCrumbs' => $crumbs,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function productShow(array $data): array
    {
        /** @var CmsProduct $product */
        $product = $data['product'];

        return self::detail($product) + [
            'gallery' => is_array($product->gallery) ? $product->gallery : [],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function newsShow(array $data): array
    {
        /** @var CmsArticle $article */
        $article = $data['article'];
        $out = self::detail($article);
        $image = OfficialPlaceholder::articleCover($article->cover, $article->slug);
        $site = $data['site'] ?? null;
        $siteName = $site instanceof SiteSetting && filled($site->site_name)
            ? (string) $site->site_name
            : (string) config('app.name', 'Site');
        $locale = app()->getLocale();
        $publishedAt = $article->published_at?->toAtomString();
        $modifiedAt = $article->updated_at?->toAtomString();
        $author = FrontJsonLd::author(
            null,
            $siteName,
            route('front.home', ['locale' => $locale]),
            route('front.about', ['locale' => $locale]),
        );

        return $out + [
            'ogImage' => $image,
            'ogType' => 'article',
            'articleMeta' => array_filter([
                'published_time' => $publishedAt,
                'modified_time' => $modifiedAt,
                'author' => $siteName,
            ]),
            'jsonLd' => FrontJsonLd::article(
                (string) $article->t('title'),
                (string) $out['description'],
                url()->current(),
                $image,
                $publishedAt,
                $modifiedAt,
                $author,
                FrontLocale::htmlLang($locale),
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function contact(array $data): array
    {
        /** @var SiteSetting $site */
        $site = $data['site'];

        return self::listing('contact') + [
            'contactNote' => filled($site->contact_note) ? self::contactNote($site->contact_note) : null,
        ];
    }

    private static function contactNote(mixed $note): mixed
    {
        $locale = app()->getLocale();
        if ($locale === 'zh_CN') {
            return $note;
        }

        return match ($note) {
            '工作日 9:00–18:00 回复留言。' => __('front.cms.contact_note_default'),
            '工作日接待来访与书面咨询，留言后我们会尽快回复。' => __('front.cms.contact_note_corp'),
            default => preg_match('/\p{Han}/u', (string) $note) && $locale !== 'zh_TW'
                ? __('front.cms.contact_note_default')
                : $note,
        };
    }

    /** @return array<string, mixed> */
    private static function search(): array
    {
        return self::listing('search') + [
            'groups' => [
                'pages' => __('front.cms.search_pages'),
                'articles' => __('front.cms.news'),
                'products' => __('front.cms.products'),
                'cases' => __('front.cms.cases'),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function listing(string $key): array
    {
        return [
            'title' => __('front.cms.'.$key),
            'description' => __('front.cms.'.$key.'_lead'),
            'corpUi' => FrontSkin::usesCorpUi(),
        ];
    }

    /** @return array<string, mixed> */
    private static function detail(CmsPage|CmsProduct|CmsArticle|CmsCase $model): array
    {
        return [
            'title' => $model->t('seo_title') ?: $model->t('title'),
            'description' => $model->t('seo_description') ?: ($model->t('excerpt') ?: __('front.meta.default_description')),
            'corpUi' => FrontSkin::usesCorpUi(),
        ];
    }
}
