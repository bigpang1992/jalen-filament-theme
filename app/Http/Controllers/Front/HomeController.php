<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsCase;
use App\Models\Cms\CmsPage;
use App\Models\Landing\LandingPage;
use App\Support\AppModules;
use App\Support\FrontSkin;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\View\View;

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

        if (SiteKind::is(SiteKind::OFFICIAL) && AppModules::enabled('cms')) {
            $home = CmsPage::query()->published()->where('kind', 'home')->orderBy('sort')->first()
                ?? CmsPage::query()->published()->where('slug', 'home')->first();

            return view('front.cms.home', [
                'adminPath' => $adminPath,
                'page' => $home,
                'articles' => CmsArticle::query()->published()->limit(3)->get(),
                'cases' => CmsCase::query()->published()->limit(3)->get(),
                'skin' => FrontSkin::current(),
            ]);
        }

        $skin = FrontSkin::current();
        if ($skin) {
            return view('front.skins.applied', [
                'adminPath' => $adminPath,
                'template' => FrontSkin::liveTemplate($skin, [
                    'brand' => null,
                ]),
            ]);
        }

        return view('front.home', [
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
