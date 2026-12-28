<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum;

use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumThreadPage;
use App\Support\Mobile\FrontView;
use Illuminate\View\View;

class ForumThreadController extends ForumController
{
    public function show(string $locale, int $id): View
    {
        $thread = $this->findThread($id);
        ForumThreadPage::countView($thread);

        return FrontView::page('front.forum.thread', ForumThreadPage::build($thread, ForumProfiles::current()));
    }
}
