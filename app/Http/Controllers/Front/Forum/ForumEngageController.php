<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum;

use App\Support\Forum\ForumEngagement;
use App\Support\Forum\ForumPaidThreads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ForumEngageController extends ForumController
{
    public function like(string $locale, int $id): RedirectResponse
    {
        $post = $this->findPost($id);
        ForumEngagement::toggleLike($this->profile(), $post);

        return redirect(url()->previous().'#p'.$post->id);
    }

    public function favorite(string $locale, int $id): RedirectResponse
    {
        $on = ForumEngagement::toggleFavorite($this->profile(), $this->findThread($id));

        return back()->with('forum_ok', __('front.forum.'.($on ? 'favorited' : 'unfavorited')));
    }

    public function vote(Request $request, string $locale, int $id): RedirectResponse
    {
        $data = $request->validate(['option_id' => ['required', 'integer']]);
        ForumEngagement::vote($this->profile(), $this->findThread($id), (int) $data['option_id']);

        return back()->with('forum_ok', __('front.forum.vote_ok'));
    }

    public function report(Request $request, string $locale, int $id): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:2', 'max:255']]);
        ForumEngagement::report($this->profile(), $this->findPost($id), $data['reason']);

        return back()->with('forum_ok', __('front.forum.report_ok'));
    }

    public function checkin(): RedirectResponse
    {
        $profile = ForumEngagement::checkin($this->profile());

        return back()->with('forum_ok', __('front.forum.checkin_ok', ['days' => $profile->checkin_streak]));
    }

    public function buy(string $locale, int $id): RedirectResponse
    {
        ForumPaidThreads::startCheckout($this->profile(), $this->findThread($id));

        return redirect()->route('front.shop.checkout');
    }
}
