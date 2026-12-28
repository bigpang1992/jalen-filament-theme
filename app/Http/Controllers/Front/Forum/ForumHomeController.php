<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum;

use App\Http\Controllers\Front\Concerns\HasShopCatalogQueries;
use App\Models\Forum\ForumModerator;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumFeed;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\Social\ForumSocialHooks;
use App\Support\Mobile\FrontView;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForumHomeController extends ForumController
{
    use HasShopCatalogQueries;

    public function portal(): View
    {
        $profile = ForumProfiles::current();
        if ($profile) {
            ForumSocialHooks::touch($profile);
        }
        ForumFeed::attachLastThreads($profile);

        return FrontView::page('front.forum.portal', [
            'profile' => $profile,
            'categories' => ForumBoards::children(null),
            'hot' => ForumFeed::sort(ForumFeed::visible($profile), ForumFeed::SORT_HOT)->limit(8)->get(),
            'latest' => ForumFeed::sort(ForumFeed::visible($profile), ForumFeed::SORT_LATEST)->limit(6)->get(),
            'products' => $this->visibleProducts()->with('media')->orderByDesc('featured')->orderByDesc('sales_count')->limit(8)->get(),
            'stats' => ForumFeed::stats(),
        ]);
    }

    public function index(): View
    {
        $profile = ForumProfiles::current();
        ForumFeed::attachLastThreads($profile);

        return FrontView::page('front.forum.index', [
            'profile' => $profile,
            'categories' => ForumBoards::children(null),
            'latest' => ForumFeed::sort(ForumFeed::visible($profile), ForumFeed::SORT_LATEST)->limit(8)->get(),
            'stats' => ForumFeed::stats(),
        ]);
    }

    public function board(Request $request, string $locale, string $slug): View
    {
        $board = ForumBoards::findBySlug($slug);
        abort_unless($board && $board->is_visible, 404);
        $profile = ForumProfiles::current();
        abort_unless(ForumAccess::canViewBoard($profile, $board), 403, __('front.forum.error_no_permission'));

        ForumFeed::attachLastThreads($profile);
        $sort = ForumFeed::normalizeSort($request->query('sort'));
        $typeId = (int) $request->query('type', 0);
        $types = $board->types()->get();
        $ids = array_values(array_intersect(ForumBoards::descendantIds((int) $board->id), ForumAccess::visibleBoardIds($profile)));

        $query = ForumFeed::withoutBlocked(ForumFeed::listing()->published()->whereIn('board_id', $ids), $profile);
        if ($typeId > 0) {
            $query->where('type_id', $typeId);
        }
        $threads = ForumFeed::sort(ForumFeed::pinnedFirst($query), $sort)->paginate(20)->withQueryString();

        return FrontView::page('front.forum.board', [
            'board' => $board,
            'chain' => ForumBoards::chain($board),
            'children' => ForumBoards::children((int) $board->id),
            'types' => $types,
            'typeId' => $typeId,
            'sort' => $sort,
            'threads' => $threads,
            'moderators' => ForumModerator::query()->with('customer.forumProfile')->where('board_id', $board->id)->get(),
            'canPost' => $profile !== null && ! $board->isCategory() && ForumAccess::can($profile, ForumAccess::POST),
            'profile' => $profile,
        ]);
    }
}
