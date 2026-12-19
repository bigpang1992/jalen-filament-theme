<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsCase;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProduct;
use App\Models\Landing\LandingPage;
use App\Models\Shop\Product;
use App\Support\AppModules;
use App\Support\SiteKind;
use App\Support\FrontLocale;
use App\Support\FrontTemplates;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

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
            ['front.docs', []],
            ['front.ai', []],
            ['front.templates.index', []],
        ];

        foreach (FrontTemplates::all() as $template) {
            $pages[] = ['front.templates.show', ['slug' => $template['slug']]];
        }

        if (AppModules::enabled('cms') && Schema::hasTable('cms_pages')) {
            $pages[] = ['front.cms.news', []];
            $pages[] = ['front.cms.cases', []];
            $pages[] = ['front.cms.contact', []];
            $pages[] = ['front.cms.search', []];
            if (Schema::hasTable('cms_products')) {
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

            if (Schema::hasTable('cms_products')) {
                foreach (CmsProduct::query()->published()->get(['slug']) as $product) {
                    $pages[] = ['front.cms.products.show', ['slug' => $product->slug]];
                }
            }
        }

        if (SiteKind::is(SiteKind::SHOP) && AppModules::enabled('shop') && Schema::hasTable('products')) {
            $pages[] = ['front.cms.products', []];
            $pages[] = ['front.cms.search', []];
            $pages[] = ['front.shop.cart', []];
            $pages[] = ['front.shop.orders', []];
            $pages[] = ['front.shop.help', []];
            foreach (Product::query()->where('is_visible', true)->get(['slug']) as $product) {
                $pages[] = ['front.cms.products.show', ['slug' => $product->slug]];
            }
        }

        if (AppModules::enabled('landing') && Schema::hasTable('landing_pages')) {
            foreach (LandingPage::query()->published()->get(['slug']) as $landing) {
                $pages[] = ['front.landing.show', ['slug' => $landing->slug]];
            }
        }

        $entries = [];

        foreach ($pages as [$name, $params]) {
            $alternates = [];

            foreach (FrontLocale::codes() as $code) {
                $alternates[FrontLocale::htmlLang($code)] = route($name, [...$params, 'locale' => $code]);
            }

            foreach ($alternates as $url) {
                $entries[] = ['loc' => $url, 'alternates' => $alternates];
            }
        }

        return response()
            ->view('front.sitemap', ['entries' => $entries])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
