<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsCase;
use App\Models\Cms\CmsChannel;
use App\Models\Cms\CmsInquiry;
use App\Models\Cms\CmsLink;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProfile;
use App\Support\SiteKind;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;

class CmsController extends Controller
{
    public function about(): View
    {
        if (! SiteKind::is(SiteKind::STARTER)) {
            $page = CmsPage::query()->published()->where(function ($query): void {
                $query->where('kind', 'about')->orWhere('slug', 'about');
            })->first();

            if ($page) {
                return $this->pageView($page);
            }
        }

        return view('front.about', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
        ]);
    }

    public function channel(string $locale, string $slug): View
    {
        $channel = CmsChannel::query()->visible()->where('slug', $slug)->firstOrFail();

        return match ($channel->type) {
            'news' => $this->news(),
            'cases' => $this->cases(),
            'contact' => $this->contact(),
            'home' => app(HomeController::class)(),
            default => $this->page($locale, $channel->target ?: $channel->slug),
        };
    }

    public function page(string $locale, string $slug): View
    {
        $page = CmsPage::query()->published()->where('slug', $slug)->firstOrFail();

        return $this->pageView($page);
    }

    public function news(): View
    {
        return view('front.cms.news-index', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
            'articles' => CmsArticle::query()->published()->paginate(10),
        ]);
    }

    public function newsShow(string $locale, string $slug): View
    {
        $article = CmsArticle::query()->published()->where('slug', $slug)->firstOrFail();

        return view('front.cms.news-show', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
            'article' => $article,
        ]);
    }

    public function cases(): View
    {
        return view('front.cms.cases-index', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
            'cases' => CmsCase::query()->published()->paginate(12),
        ]);
    }

    public function caseShow(string $locale, string $slug): View
    {
        $case = CmsCase::query()->published()->where('slug', $slug)->firstOrFail();

        return view('front.cms.case-show', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
            'case' => $case,
        ]);
    }

    public function contact(): View
    {
        $site = SiteSetting::current();

        return view('front.cms.contact', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
            'site' => $site,
            'profile' => CmsProfile::current(),
            'links' => CmsLink::query()->visible()->get(),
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
        ]);

        CmsInquiry::query()->create([
            ...$data,
            'status' => 'new',
            'source' => 'contact',
            'ip' => $request->ip(),
        ]);

        return back()->with('cms_ok', __('front.cms.contact_ok'));
    }

    private function pageView(CmsPage $page): View
    {
        return view('front.cms.page', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
            'page' => $page,
        ]);
    }
}
