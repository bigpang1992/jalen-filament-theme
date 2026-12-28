<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum\Play;

use App\Http\Controllers\Front\Forum\ForumController;
use App\Support\Forum\Play\ForumBounties;
use Illuminate\Http\RedirectResponse;

class ForumBountyController extends ForumController
{
    public function accept(string $locale, int $id): RedirectResponse
    {
        $post = $this->findReadablePost($id);
        ForumBounties::accept($this->profile(), $post);

        return redirect()->route('front.forum.thread', ['id' => $post->thread_id])->with('forum_ok', __('forum_play.bounty_accepted'));
    }

    public function cancel(string $locale, int $id): RedirectResponse
    {
        $thread = $this->findThread($id);
        ForumBounties::cancel($this->profile(), $thread);

        return redirect()->route('front.forum.thread', ['id' => $thread->id])->with('forum_ok', __('forum_play.bounty_cancelled'));
    }
}
