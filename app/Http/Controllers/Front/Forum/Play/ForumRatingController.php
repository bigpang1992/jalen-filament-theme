<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum\Play;

use App\Http\Controllers\Front\Forum\ForumController;
use App\Support\Forum\Play\ForumRatings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ForumRatingController extends ForumController
{
    public function store(Request $request, string $locale, int $id): RedirectResponse
    {
        $data = $request->validate([
            'score' => ['required', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:120'],
        ]);
        $post = $this->findReadablePost($id);
        ForumRatings::rate($this->profile(), $post, (int) $data['score'], $data['reason'] ?? null);

        return back()->withFragment('p'.$post->id)->with('forum_ok', __('forum_play.rated_ok'));
    }
}
