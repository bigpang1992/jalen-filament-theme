<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum\Content;

use App\Http\Controllers\Front\Forum\ForumController;
use App\Support\Forum\Content\ForumRevisions;
use App\Support\Mobile\FrontView;
use Illuminate\View\View;

class ForumRevisionController extends ForumController
{
    public function index(string $locale, int $id): View
    {
        $profile = $this->profile();
        $post = $this->findPost($id);
        abort_unless(ForumRevisions::canView($profile, $post, $post->thread), 403);

        return FrontView::page('front.forum.content.revisions', [
            'post' => $post,
            'thread' => $post->thread,
            'revisions' => ForumRevisions::list($post),
        ]);
    }
}
