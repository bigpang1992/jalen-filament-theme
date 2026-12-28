<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum\Content;

use App\Http\Controllers\Front\Forum\ForumController;
use App\Models\Forum\ForumTag;
use App\Support\Forum\Content\ForumTags;
use App\Support\Forum\ForumProfiles;
use App\Support\Mobile\FrontView;
use Illuminate\View\View;

class ForumTagController extends ForumController
{
    public function index(): View
    {
        $tags = ForumTags::popular(ForumProfiles::current(), 100);

        return FrontView::page('front.forum.content.tags', [
            'tags' => $tags,
            'peak' => max(1, (int) $tags->max('thread_count')),
        ]);
    }

    public function show(string $locale, int $id): View
    {
        $tag = ForumTag::query()->active()->findOrFail($id);
        $threads = ForumTags::threads($tag, ForumProfiles::current())->paginate(20);
        abort_if($threads->total() === 0, 404);

        return FrontView::page('front.forum.content.tag', ['tag' => $tag, 'threads' => $threads]);
    }
}
