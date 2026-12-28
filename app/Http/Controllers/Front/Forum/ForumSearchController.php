<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum;

use App\Http\Controllers\Front\ShopCatalogController;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\Play\ForumSearchFilters;
use App\Support\Mobile\FrontView;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForumSearchController extends ForumController
{
    public const THREADS = 'threads';

    public const PRODUCTS = 'products';

    public function search(Request $request): View
    {
        $raw = $request->query('q', '');
        $term = mb_substr(trim(is_string($raw) ? $raw : ''), 0, 60);

        if ($request->query('type') === self::PRODUCTS) {
            $request->query->set('q', $term);

            return app(ShopCatalogController::class)->search($request)->with('forumSearch', true);
        }

        $profile = ForumProfiles::current();
        $filters = ForumSearchFilters::fromRequest($request, $profile);
        $threads = $term === '' && ! $filters->canBrowse()
            ? null
            : $filters->query($profile, $term)->paginate(20)->appends($filters->toQuery($term));

        return FrontView::page('front.forum.search', [
            'term' => $term,
            'filters' => $filters,
            'boards' => ForumSearchFilters::boards($profile),
            'threads' => $threads,
        ]);
    }
}
