<?php

namespace App\Http\Controllers\Front;

use App\Support\AppModules;
use App\Support\FrontVisualEdit;
use App\VisualEdit\LandingHeroStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Jalen\FilamentTheme\VisualEdit\Contracts\VisualEditStore;
use Jalen\FilamentTheme\VisualEdit\Http\SavesVisualEditPatches;
use Jalen\FilamentTheme\VisualEdit\VisualEdit;

final class SaveLandingHeroCopy extends SavesVisualEditPatches
{
    private string $slug = '';

    public function __invoke(Request $request): JsonResponse
    {
        if (! AppModules::enabled('landing')) {
            abort(404);
        }
        if (! VisualEdit::siteEnabled()) {
            abort(403);
        }

        $this->slug = (string) $request->route('slug');

        return parent::__invoke($request);
    }

    protected function permission(): string
    {
        return FrontVisualEdit::PERMISSION;
    }

    protected function store(): VisualEditStore
    {
        return new LandingHeroStore($this->slug);
    }
}
