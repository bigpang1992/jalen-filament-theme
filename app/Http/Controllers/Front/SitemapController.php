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
use App\Support\FrontLocale;
use App\Support\FrontSeo;
use App\Support\FrontTemplates;
use App\Support\SiteKind;
use App\Support\TableExists;
use Illuminate\Http\Response;

/**
 * /sitemap.xml：每个前台页面 × 每种语言一条，附 xhtml:link hreflang 互指。
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $pages = [
            ['front.home', []],
            ['front.about', []],
        ];

        if (! SiteKind::isDeliverable()) {
            $pages[] = ['front.docs', []];
            $pages[] = ['front.ai', []];
            $pages[] = ['front.templates.index', []];
            foreach (FrontTemplates::all() as $template) {
                $pages[] = ['front.templates.show', ['slug' => $template['slug']]];
            }
        }

        if (AppModules::enabled('cms') && TableExists::has('cms_pages')) {
            $pages[] = ['front.cms.news', []];
            $pages[] = ['front.cms.cases', []];
            $pages[] = ['front.cms.contact', []];
            if (TableExists::has('cms_products')) {
                $pages[] = ['front.cms.products', []];
            }

            foreach (CmsPage::query()->published()->get(['slug', 'kind']) as $page) {
                if (in_array($page->kind, ['home', 'about'], true) || in_array($page->slug, ['home', 'about'], true)) {
                    continue;
                }
                $pages[] = ['front.cms.page', ['slug' => $page->slug]];
            }

            foreach (CmsArticle::query()->published()->get(['slug']) as $article) {
                $pages[] = ['front.cms.news.show', ['slug' => $article->slug]];
            }

            foreach (CmsCase::query()->published()->get(['slug']) as $case) {
                $pages[] = ['front.cms.cases.show', ['slug' => $case->slug]];
            }

            if (TableExists::has('cms_products')) {
                foreach (CmsProduct::query()->published()->get(['slug']) as $product) {
                    $pages[] = ['front.cms.products.show', ['slug' => $product->slug]];
                }
            }
        }

        if (SiteKind::is(SiteKind::SHOP) && AppModules::enabled('shop') && TableExists::has('products')) {
            $pages[] = ['front.cms.products', []];
            $pages[] = ['front.shop.help', []];
            $pages[] = ['front.shop.seckills', []];
            $pages[] = ['front.shop.coupon_center', []];
            $pages[] = ['front.cms.news', []];
            $pages[] = ['front.shop.groups', []];
            $pages[] = ['front.shop.brands', []];
            if (TableExists::has('brands')) {
                foreach (Brand::query()->where('is_visible', true)->get(['slug']) as $brand) {
                    $pages[] = ['front.shop.brand', ['slug' => $brand->slug]];
                }
            }
            if (TableExists::has('shop_articles')) {
                foreach (ShopArticle::query()->visible()->get(['slug', 'kind']) as $article) {
                    $pages[] = match ($article->kind) {
                        'help' => ['front.shop.help.show', ['slug' => $article->slug]],
                        'page' => ['front.cms.page', ['slug' => $article->slug]],
                        default => ['front.cms.news.show', ['slug' => $article->slug]],
                    };
                }
            }
            foreach (Product::query()->where('is_visible', true)->get(['slug']) as $product) {
                $pages[] = ['front.cms.products.show', ['slug' => $product->slug]];
            }
        }

        if (AppModules::enabled('landing') && TableExists::has('landing_pages')) {
            foreach (LandingPage::query()->published()->get(['slug']) as $landing) {
                $pages[] = ['front.landing.show', ['slug' => $landing->slug]];
            }
        }

        $entries = [];

        foreach ($pages as [$name, $params]) {
            if (! FrontSeo::shouldIndex($name)) {
                continue;
            }

            $alternates = [];

            foreach (FrontLocale::publicCodes() as $code) {
                $alternates[FrontLocale::htmlLang($code)] = route($name, [...$params, 'locale' => $code]);
            }

            $alternates = FrontSeo::withXDefault($alternates);

            foreach ($alternates as $hreflang => $url) {
                if ($hreflang === 'x-default') {
                    continue;
                }
                $entries[] = ['loc' => $url, 'alternates' => $alternates];
            }
        }

        return response()
            ->view('front.sitemap', ['entries' => $entries])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
