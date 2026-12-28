<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Front\Forum\ForumSearchController;
use App\Support\AppModules;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function products(Request $request): View
    {
        if (AppModules::enabled('cms')) {
            return app(CmsController::class)->products($request);
        }
        if (AppModules::hasStorefront()) {
            return app(ShopCatalogController::class)->index($request);
        }

        abort(404);
    }

    public function productShow(string $locale, string $slug): View
    {
        if (AppModules::enabled('cms')) {
            return app(CmsController::class)->productShow($locale, $slug);
        }
        if (AppModules::hasStorefront()) {
            return app(ShopCatalogController::class)->show($locale, $slug);
        }

        abort(404);
    }

    public function search(Request $request): View
    {
        if (AppModules::enabled('cms')) {
            return app(CmsController::class)->search($request);
        }
        if (AppModules::hasForum()) {
            return app(ForumSearchController::class)->search($request);
        }
        if (AppModules::hasStorefront()) {
            return app(ShopCatalogController::class)->search($request);
        }

        abort(404);
    }
}
