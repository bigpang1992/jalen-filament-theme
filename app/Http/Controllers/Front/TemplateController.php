<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Support\FrontSkin;
use App\Support\FrontTemplates;
use App\Support\Mobile\FrontView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;

class TemplateController extends Controller
{
    public function index(): View
    {
        $adminPath = trim((string) config('jalen-foundation.admin_path', 'admin'), '/');
        $templates = FrontTemplates::all();

        return FrontView::page('front.templates.index', [
            'adminPath' => $adminPath,
            'templates' => $templates,
            'groups' => FrontTemplates::groupedByIndustry(),
            'currentSkin' => FrontSkin::currentSlug(),
        ]);
    }

    public function show(string $locale, string $slug): View
    {
        $template = FrontTemplates::find($slug);

        if ($template === null) {
            abort(404);
        }

        $adminPath = trim((string) config('jalen-foundation.admin_path', 'admin'), '/');

        return FrontView::page('front.templates.show', [
            'adminPath' => $adminPath,
            'template' => $template,
            'prompt' => FrontTemplates::prompt($slug),
            'templates' => FrontTemplates::all(),
            'currentSkin' => FrontSkin::currentSlug(),
        ]);
    }

    public function apply(Request $request, string $locale, string $slug): RedirectResponse
    {
        if (! auth('admin')->check()) {
            $adminPath = trim((string) config('jalen-foundation.admin_path', 'j7p3w8'), '/');

            return redirect('/'.$adminPath.'/login');
        }

        $admin = auth('admin')->user();
        abort_unless(
            $admin instanceof AdminUser && ($admin->isSuperAdmin() || $admin->hasPermission('settings.manage')),
            403,
        );

        if (FrontTemplates::find($slug) === null) {
            abort(404);
        }

        FrontSkin::applyWithDemoContent($slug);

        $home = route('front.home');

        return redirect()
            ->to($home)
            ->with('cms_ok', __('front.templates.applied'));
    }
}
