<?php

namespace App\Http\Controllers\Front;

use App\Support\AppModules;
use App\Support\FrontVisualEdit;
use App\Support\SiteKind;
use App\VisualEdit\OfficialHomeStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Jalen\FilamentTheme\VisualEdit\Contracts\VisualEditStore;
use Jalen\FilamentTheme\VisualEdit\Http\SavesVisualEditPatches;
use Jalen\FilamentTheme\VisualEdit\VisualEdit;

final class SaveOfficialHomeCopy extends SavesVisualEditPatches
{
    public function __invoke(Request $request): JsonResponse
    {
        if (! SiteKind::is(SiteKind::OFFICIAL) || ! AppModules::enabled('cms')) {
            abort(404);
        }
        if (! VisualEdit::siteEnabled()) {
            abort(403);
        }

        return parent::__invoke($request);
    }

    protected function permission(): string
    {
        return FrontVisualEdit::PERMISSION;
    }

    protected function store(): VisualEditStore
    {
        return new OfficialHomeStore;
    }
}
