<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsCase;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProduct;
use App\Models\Landing\LandingPage;
use App\Models\Shop\Brand;
use App\Models\Shop\Product;
use App\Models\Shop\ShopArticle;
use App\Support\AppModules;
use App\Support\Forum\ForumSitemap;
use App\Support\FrontLocale;
use App\Support\FrontSeo;
use App\Support\FrontTemplates;
use App\Support\Shop\ShopDigital;
use App\Support\SiteKind;
use App\Support\TableExists;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/**
 * /sitemap.xml：每个前台页面 × 每种语言一条，附 xhtml:link hreflang 互指。
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $pages = [
            ['front.home', [], $this->cmsPageBySlug('home')],
            ['front.about', [], $this->cmsPageBySlug('about')],
        ];

        if (! SiteKind::isDeliverable()) {
            $pages[] = ['front.docs', [], null];
            $pages[] = ['front.ai', [], null];
            $pages[] = ['front.templates.index', [], null];
            foreach (FrontTemplates::all() as $template) {
                $pages[] = ['front.templates.show', ['slug' => $template['slug']], null];
            }
        }

        if (AppModules::enabled('cms') && TableExists::has('cms_pages')) {
            $pages[] = ['front.cms.news', [], null];
            $pages[] = ['front.cms.cases', [], null];
            $pages[] = ['front.cms.contact', [], null];
            if (TableExists::has('cms_products')) {
                $pages[] = ['front.cms.products', [], null];
            }

            foreach (CmsPage::query()->published()->get(['slug', 'kind', 'title', 'i18n', 'updated_at']) as $page) {
                if (in_array($page->kind, ['home', 'about'], true) || in_array($page->slug, ['home', 'about'], true)) {
                    continue;
                }
                $pages[] = ['front.cms.page', ['slug' => $page->slug], $page];
            }

            foreach (CmsArticle::query()->published()->get(['slug', 'title', 'i18n', 'updated_at']) as $article) {
                $pages[] = ['front.cms.news.show', ['slug' => $article->slug], $article];
            }

            foreach (CmsCase::query()->published()->get(['slug', 'title', 'i18n', 'updated_at']) as $case) {
                $pages[] = ['front.cms.cases.show', ['slug' => $case->slug], $case];
            }

            if (TableExists::has('cms_products')) {
                foreach (CmsProduct::query()->published()->get(['slug', 'title', 'i18n', 'updated_at']) as $product) {
                    $pages[] = ['front.cms.products.show', ['slug' => $product->slug], $product];
                }
            }
        }

        if (AppModules::hasStorefront() && TableExists::has('products')) {
            $pages[] = ['front.cms.products', [], null];
            $pages[] = ['front.shop.help', [], null];
            $pages[] = ['front.shop.seckills', [], null];
            $pages[] = ['front.shop.coupon_center', [], null];
            $pages[] = ['front.cms.news', [], null];
            $pages[] = ['front.shop.groups', [], null];
            $pages[] = ['front.shop.brands', [], null];
            if (TableExists::has('brands')) {
                foreach (Brand::query()->where('is_visible', true)->get(['slug', 'updated_at']) as $brand) {
                    $pages[] = ['front.shop.brand', ['slug' => $brand->slug], $brand];
                }
            }
            if (TableExists::has('shop_articles')) {
                foreach (ShopArticle::query()->visible()->get(['slug', 'kind', 'updated_at']) as $article) {
                    $pages[] = match ($article->kind) {
                        'help' => ['front.shop.help.show', ['slug' => $article->slug], $article],
                        'page' => ['front.cms.page', ['slug' => $article->slug], $article],
                        default => ['front.cms.news.show', ['slug' => $article->slug], $article],
                    };
                }
            }
            foreach (ShopDigital::scopeCatalog(Product::query()->where('is_visible', true))->get(['slug', 'updated_at']) as $product) {
                $pages[] = ['front.cms.products.show', ['slug' => $product->slug], $product];
            }
        }

        $pages = [...$pages, ...ForumSitemap::pages()];

        if (AppModules::enabled('landing') && TableExists::has('landing_pages')) {
            foreach (LandingPage::query()->published()->get(['slug', 'title', 'i18n', 'updated_at']) as $landing) {
                $pages[] = ['front.landing.show', ['slug' => $landing->slug], $landing];
            }
        }

        $entries = [];

        foreach ($pages as [$name, $params, $model]) {
            if (! FrontSeo::shouldIndex($name)) {
                continue;
            }

            $alternates = [];

            foreach ($this->localesFor($model) as $code) {
                $alternates[FrontLocale::htmlLang($code)] = route($name, [...$params, 'locale' => $code]);
            }

            if ($alternates === []) {
                continue;
            }

            $alternates = FrontSeo::withXDefault($alternates);
            $section = $this->sectionFor($name);
            $lastmod = null;
            if ($model instanceof Model && $model->getAttribute('updated_at') !== null) {
                $lastmod = Carbon::parse($model->getAttribute('updated_at'))->toAtomString();
            }
            $changefreq = FrontSeo::sitemapChangefreq($section);

            foreach ($alternates as $hreflang => $url) {
                if ($hreflang === 'x-default') {
                    continue;
                }
                $entry = [
                    'loc' => $url,
                    'alternates' => $alternates,
                    'changefreq' => $changefreq,
                ];
                if ($lastmod !== null) {
                    $entry['lastmod'] = $lastmod;
                }
                $entries[] = $entry;
            }
        }

        return response()
            ->view('front.sitemap', ['entries' => $entries])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    private function sectionFor(string $routeName): string
    {
        return match ($routeName) {
            'front.home' => 'home',
            'front.about' => 'legal',
            'front.cms.news', 'front.shop.brands', 'front.cms.products', 'front.cms.cases' => 'listing',
            'front.shop.brand' => 'brand',
            'front.cms.products.show' => 'product',
            'front.cms.news.show' => 'article',
            'front.shop.help', 'front.shop.help.show' => 'faq',
            default => 'page',
        };
    }

    private function cmsPageBySlug(string $slug): ?CmsPage
    {
        if (! AppModules::enabled('cms') || ! TableExists::has('cms_pages')) {
            return null;
        }

        return CmsPage::query()->published()->where('slug', $slug)->first(['slug', 'kind', 'title', 'i18n', 'updated_at']);
    }

    /**
     * @return list<string>
     */
    private function localesFor(mixed $model): array
    {
        $codes = [];
        foreach (FrontLocale::publicCodes() as $code) {
            if ($model instanceof Model && method_exists($model, 'hasLocaleCopy') && ! $model->hasLocaleCopy($code)) {
                continue;
            }
            $codes[] = $code;
        }

        return $codes;
    }
}
