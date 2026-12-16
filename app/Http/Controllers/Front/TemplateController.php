<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Support\FrontTemplates;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function index(): View
    {
        $adminPath = trim((string) config('jalen-foundation.admin_path', 'admin'), '/');
        $templates = FrontTemplates::all();

        return view('front.templates.index', [
            'adminPath' => $adminPath,
            'templates' => $templates,
            'groups' => FrontTemplates::groupedByIndustry(),
        ]);
    }

    public function show(string $locale, string $slug): View
    {
        $template = FrontTemplates::find($slug);

        if ($template === null) {
            abort(404);
        }

        $adminPath = trim((string) config('jalen-foundation.admin_path', 'admin'), '/');

        return view('front.templates.show', [
            'adminPath' => $adminPath,
            'template' => $template,
            'prompt' => FrontTemplates::prompt($slug),
            'templates' => FrontTemplates::all(),
        ]);
    }
}
