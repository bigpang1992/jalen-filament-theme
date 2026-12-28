<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Front\Forum\ForumHomeController;
use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProductCategory;
use App\Models\Cms\CmsProfile;
use App\Models\Landing\LandingPage;
use App\Support\AppModules;
use App\Support\FrontSkin;
use App\Support\Mobile\FrontView;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use App\Support\TableExists;
use Illuminate\View\View;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $adminPath = trim((string) config('jalen-foundation.admin_path', 'admin'), '/');

        if (SiteKind::is(SiteKind::LANDING) && AppModules::enabled('landing')) {
            $page = $this->landingHome();
            if ($page) {
                return app(LandingController::class)->render($page);
            }
        }

        if (SiteKind::is(SiteKind::FORUM_SHOP) && AppModules::hasForum()) {
            return app(ForumHomeController::class)->portal();
        }

        if (SiteKind::is(SiteKind::SHOP) && AppModules::enabled('shop')) {
            return app(ShopCatalogController::class)->home();
        }

        if (SiteKind::is(SiteKind::OFFICIAL) && AppModules::enabled('cms')) {
            $home = CmsPage::query()->published()->where('kind', 'home')->orderBy('sort')->first()
                ?? CmsPage::query()->published()->where('slug', 'home')->first();

            $about = CmsPage::query()->published()->where(function ($query): void {
                $query->where('kind', 'about')->orWhere('slug', 'about');
            })->first();

            $sustainability = CmsPage::query()->published()->where('slug', 'sustainability')->first();

            $categories = collect();
            if (TableExists::has('cms_product_categories')) {
                $categories = CmsProductCategory::query()
                    ->visible()
                    ->with(['products' => fn ($query) => $query->published()->orderByDesc('is_featured')->orderBy('sort')])
                    ->get();
            }

            return FrontView::page('front.cms.home', [
                'adminPath' => $adminPath,
                'page' => $home,
                'about' => $about,
                'sustainability' => $sustainability,
                'categories' => $categories,
                'articles' => CmsArticle::query()->published()->limit(6)->get(),
                'profile' => CmsProfile::current(),
                'site' => SiteSetting::current(),
                'skin' => FrontSkin::current(),
            ]);
        }

        $skin = FrontSkin::current();
        if ($skin) {
            return FrontView::page('front.skins.applied', [
                'adminPath' => $adminPath,
                'template' => FrontSkin::liveTemplate($skin, [
                    'brand' => null,
                ]),
            ]);
        }

        return FrontView::page('front.home', [
            'adminPath' => $adminPath,
        ]);
    }

    private function landingHome(): ?LandingPage
    {
        $id = SiteRuntime::landingHomeId();
        if ($id) {
            $page = LandingPage::query()->published()->find($id);
            if ($page) {
                return $page;
            }
        }

        return LandingPage::query()->published()->where('is_home', true)->first()
            ?? LandingPage::query()->published()->orderBy('id')->first();
    }
}
