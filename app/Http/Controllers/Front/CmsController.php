<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsCase;
use App\Models\Cms\CmsChannel;
use App\Models\Cms\CmsInquiry;
use App\Models\Cms\CmsLink;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProduct;
use App\Models\Cms\CmsProductCategory;
use App\Models\Cms\CmsProfile;
use App\Support\AppModules;
use App\Support\FrontNotify;
use App\Support\FrontSearch;
use App\Support\Mobile\FrontView;
use App\Support\OfficialCatalog;
use App\Support\SiteKind;
use App\Support\TableExists;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;

class CmsController extends Controller
{
    public function about(): View
    {
        if (AppModules::hasStorefront()) {
            return app(ShopContentController::class)->pageShow(app()->getLocale(), 'about');
        }

        if (! SiteKind::is(SiteKind::STARTER)) {
            $page = CmsPage::query()->published()->where(function ($query): void {
                $query->where('kind', 'about')->orWhere('slug', 'about');
            })->first();

            if ($page) {
                return $this->pageView($page);
            }
        }

        return FrontView::page('front.about', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
        ]);
    }

    public function channel(string $locale, string $slug): View
    {
        $channel = CmsChannel::query()->visible()->where('slug', $slug)->firstOrFail();

        return match ($channel->type) {
            'news' => $this->news(request()),
            'products' => $this->products(request()),
            'cases' => $this->cases(),
            'contact' => $this->contact(request()),
            'home' => app(HomeController::class)(),
            default => $this->page($locale, $channel->target ?: $channel->slug),
        };
    }

    public function page(string $locale, string $slug): View
    {
        if (AppModules::hasStorefront()) {
            return app(ShopContentController::class)->pageShow($locale, $slug);
        }
        abort_unless(AppModules::enabled('cms'), 404);

        $page = CmsPage::query()->published()->where('slug', $slug)->firstOrFail();

        return $this->pageView($page);
    }

    public function news(Request $request): View
    {
        if (AppModules::hasStorefront()) {
            return app(ShopContentController::class)->news();
        }
        abort_unless(AppModules::enabled('cms'), 404);

        $category = trim((string) $request->query('category', ''));
        $query = CmsArticle::query()->published();
        if ($category !== '') {
            $locale = app()->getLocale();
            $query->where(function ($inner) use ($category, $locale): void {
                $inner->where('category', $category)
                    ->orWhere('i18n->'.$locale.'->category', $category)
                    ->orWhere('i18n->en->category', $category)
                    ->orWhere('i18n->zh_CN->category', $category);
            });
        }

        $categories = CmsArticle::query()
            ->published()
            ->get(['id', 'category', 'i18n'])
            ->map(fn (CmsArticle $article): string => trim((string) $article->t('category')))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return FrontView::page('front.cms.news-index', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
            'articles' => $query->paginate(10)->withQueryString(),
            'categories' => $categories,
            'category' => $category,
        ]);
    }

    public function newsShow(string $locale, string $slug): View
    {
        if (AppModules::hasStorefront()) {
            return app(ShopContentController::class)->newsShow($locale, $slug);
        }
        abort_unless(AppModules::enabled('cms'), 404);

        $article = CmsArticle::query()->published()->where('slug', $slug)->firstOrFail();

        $prev = CmsArticle::query()
            ->published()
            ->where(function ($query) use ($article): void {
                $query->where('published_at', '>', $article->published_at)
                    ->orWhere(function ($inner) use ($article): void {
                        $inner->where('published_at', $article->published_at)->where('id', '>', $article->id);
                    });
            })
            ->reorder()
            ->orderBy('published_at')
            ->orderBy('id')
            ->first();

        $next = CmsArticle::query()
            ->published()
            ->where(function ($query) use ($article): void {
                $query->where('published_at', '<', $article->published_at)
                    ->orWhere(function ($inner) use ($article): void {
                        $inner->where('published_at', $article->published_at)->where('id', '<', $article->id);
                    });
            })
            ->reorder()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();

        return FrontView::page('front.cms.news-show', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
            'article' => $article,
            'prev' => $prev,
            'next' => $next,
        ]);
    }

    public function products(Request $request): View
    {
        abort_unless(TableExists::has('cms_products'), 404);

        $categorySlug = trim((string) $request->query('category', ''));
        $query = CmsProduct::query()->published()->with('category');
        $activeCategory = null;

        if ($categorySlug !== '') {
            $activeCategory = CmsProductCategory::query()->visible()->where('slug', $categorySlug)->first();
            if (! $activeCategory) {
                abort(404);
            }
            $query->where('category_id', $activeCategory->id);
        }

        return FrontView::page('front.cms.products-index', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
            'products' => $query->paginate(12)->withQueryString(),
            'categories' => CmsProductCategory::query()->visible()->get(),
            'category' => $activeCategory,
        ]);
    }

    public function productShow(string $locale, string $slug): View
    {
        abort_unless(TableExists::has('cms_products'), 404);

        $product = CmsProduct::query()->published()->with('category')->where('slug', $slug)->firstOrFail();

        $related = CmsProduct::query()
            ->published()
            ->where('id', '!=', $product->id)
            ->when($product->category_id, fn ($query) => $query->where('category_id', $product->category_id))
            ->limit(3)
            ->get();

        return FrontView::page('front.cms.product-show', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
            'product' => $product,
            'related' => $related,
        ]);
    }

    public function search(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));

        return FrontView::page('front.cms.search', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
            'term' => $term,
            'results' => FrontSearch::query($term),
        ]);
    }

    public function cases(): View
    {
        return FrontView::page('front.cms.cases-index', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
            'cases' => CmsCase::query()->published()->paginate(12),
        ]);
    }

    public function caseShow(string $locale, string $slug): View
    {
        $case = CmsCase::query()->published()->where('slug', $slug)->firstOrFail();

        return FrontView::page('front.cms.case-show', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
            'case' => $case,
        ]);
    }

    public function contact(Request $request): View
    {
        $site = SiteSetting::current();
        $subject = trim((string) $request->query('subject', $request->query('product', '')));

        return FrontView::page('front.cms.contact', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
            'site' => $site,
            'profile' => CmsProfile::current(),
            'links' => CmsLink::query()->visible()->get(),
            'prefillSubject' => $subject,
        ]);
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'subject' => ['nullable', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:4000'],
            'source' => ['nullable', 'string', 'max:40'],
        ]);

        $source = in_array($data['source'] ?? '', ['contact', 'careers'], true) ? $data['source'] : 'contact';
        unset($data['source']);

        $inquiry = CmsInquiry::query()->create([
            ...$data,
            'status' => 'new',
            'source' => $source,
            'ip' => $request->ip(),
        ]);

        FrontNotify::inquiry(
            $data['name'],
            $data['email'] ?? null,
            $data['phone'] ?? null,
            $data['subject'] ?? null,
            $data['message'],
            $source,
            $inquiry,
        );

        return back()->with('cms_ok', $source === 'careers' ? __('front.cms.careers_ok') : __('front.cms.contact_ok'));
    }

    private function pageView(CmsPage $page): View
    {
        $profile = CmsProfile::current();
        $showStats = $page->kind === 'about' || $page->slug === 'about';
        $isAbout = $showStats;
        $isCareers = $page->slug === 'careers';

        return FrontView::page('front.cms.page', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
            'page' => $page,
            'stats' => $showStats ? $profile->statItems() : [],
            'certs' => $isAbout ? OfficialCatalog::certs() : [],
            'timeline' => $isAbout ? OfficialCatalog::timeline() : [],
            'jobs' => $isCareers ? OfficialCatalog::jobs() : [],
        ]);
    }
}
