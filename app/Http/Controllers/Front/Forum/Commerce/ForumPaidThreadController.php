<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum\Commerce;

use App\Http\Controllers\Front\Forum\ForumController;
use App\Support\Forum\ForumAuthorIncome;
use App\Support\Forum\ForumPaidThreads;
use App\Support\Mobile\FrontView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForumPaidThreadController extends ForumController
{
    public function listing(Request $request, string $locale, int $id): RedirectResponse
    {
        $data = $request->validate(['listed' => ['required', 'boolean']]);
        $listed = (bool) $data['listed'];
        ForumPaidThreads::setListed($this->findThread($id), $listed, $this->profile());

        return back()->with('forum_ok', __($listed ? 'forum_commerce.listed_ok' : 'forum_commerce.unlisted_ok'));
    }

    public function reprice(Request $request, string $locale, int $id): RedirectResponse
    {
        $data = $request->validate(['price' => ['required', 'numeric', 'min:0.01', 'max:'.ForumPaidThreads::PRICE_CEILING]]);
        ForumPaidThreads::reprice($this->findThread($id), (float) $data['price'], $this->profile());

        return back()->with('forum_ok', __('forum_commerce.repriced_ok'));
    }

    public function earnings(): View
    {
        $authorId = (int) $this->profile()->customer_id;

        return FrontView::page('front.forum.commerce.earnings', [
            'summary' => ForumPaidThreads::earningsSummary($authorId),
            'records' => ForumPaidThreads::listEarnings($authorId),
            'debt' => ForumAuthorIncome::debt($authorId),
        ]);
    }
}
