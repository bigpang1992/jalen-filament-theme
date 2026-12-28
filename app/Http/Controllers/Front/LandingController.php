<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Landing\LandingLead;
use App\Models\Landing\LandingPage;
use App\Support\FrontNotify;
use App\Support\FrontSkin;
use App\Support\FrontTemplates;
use App\Support\Mobile\FrontView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function show(string $locale, string $slug): View
    {
        $page = LandingPage::query()->published()->where('slug', $slug)->firstOrFail();

        return $this->render($page);
    }

    public function render(LandingPage $page): View
    {
        $skinSlug = $page->skin ?: FrontSkin::currentSlug();
        $template = $skinSlug ? FrontTemplates::find($skinSlug) : FrontSkin::current();

        return FrontView::page('front.landing.show', [
            'adminPath' => trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
            'page' => $page,
            'template' => $template,
        ]);
    }

    public function submit(Request $request, string $locale, string $slug): RedirectResponse
    {
        $page = LandingPage::query()->published()->where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'message' => ['nullable', 'string', 'max:4000'],
        ]);

        $lead = LandingLead::query()->create([
            ...$data,
            'landing_page_id' => $page->id,
            'status' => 'new',
            'ip' => $request->ip(),
        ]);

        $pageEmail = filled($page->notify_email ?? null) ? (string) $page->notify_email : null;
        FrontNotify::lead(
            $data['name'],
            $data['email'] ?? null,
            $data['phone'] ?? null,
            $data['message'] ?? null,
            $page->slug,
            $pageEmail,
            $lead,
        );

        return back()->with('landing_ok', __('front.landing.lead_ok'));
    }
}
