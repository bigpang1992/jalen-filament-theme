<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum;

use App\Http\Controllers\Controller;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumProfiles;

abstract class ForumController extends Controller
{
    protected function profile(): ForumProfile
    {
        return ForumProfiles::current() ?? abort(403);
    }

    protected function findThread(int $id): ForumThread
    {
        $thread = ForumThread::query()->find($id);
        abort_unless($thread && ForumAccess::canOpenThread(ForumProfiles::current(), $thread), 404);

        return $thread;
    }

    /** 只放行已发布且当前会员能阅读正文的帖子。 */
    protected function findReadablePost(int $id): ForumPost
    {
        $post = $this->findPost($id);
        abort_unless($post->isPublished() && $post->thread->isPublished() && ForumAccess::canReadBody(ForumProfiles::current(), $post->thread), 404);

        return $post;
    }

    protected function findPost(int $id): ForumPost
    {
        $post = ForumPost::query()->with('thread')->find($id);
        abort_unless($post && $post->status !== ForumThread::DELETED && ForumAccess::canOpenThread(ForumProfiles::current(), $post->thread), 404);

        return $post;
    }
}
