<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum\Social;

use App\Enums\Forum\ForumRelationTab;
use App\Http\Controllers\Front\Forum\ForumController;
use App\Support\Forum\Social\ForumFollows;
use App\Support\Forum\Social\ForumRelationList;
use App\Support\Mobile\FrontView;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForumRelationController extends ForumController
{
    public function index(Request $request): View
    {
        $profile = $this->profile();
        $tab = ForumRelationTab::fromInput($request->query('tab'));
        if ($tab === ForumRelationTab::Feed) {
            return FrontView::page('front.forum.social.relations', ['tab' => $tab, 'threads' => ForumRelationList::feed($profile)]);
        }

        $rows = ForumRelationList::members($profile, $tab);
        $ids = $rows->getCollection()
            ->map(fn (Model $row): int => (int) $row->getRelation('peer')?->customer_id)
            ->filter()
            ->values()
            ->all();

        return FrontView::page('front.forum.social.relations', [
            'tab' => $tab,
            'rows' => $rows,
            'followed' => $tab === ForumRelationTab::Blocked ? [] : ForumRelationList::followedAmong((int) $profile->customer_id, $ids),
        ]);
    }

    public function follow(string $locale, int $id): RedirectResponse
    {
        ForumFollows::follow($this->profile(), $id);

        return back()->with('forum_ok', __('forum_social.followed'));
    }

    public function unfollow(string $locale, int $id): RedirectResponse
    {
        ForumFollows::unfollow($this->profile(), $id);

        return back()->with('forum_ok', __('forum_social.unfollowed'));
    }

    public function block(string $locale, int $id): RedirectResponse
    {
        ForumFollows::block($this->profile(), $id);

        return back()->with('forum_ok', __('forum_social.blocked'));
    }

    public function unblock(string $locale, int $id): RedirectResponse
    {
        ForumFollows::unblock($this->profile(), $id);

        return back()->with('forum_ok', __('forum_social.unblocked'));
    }
}
