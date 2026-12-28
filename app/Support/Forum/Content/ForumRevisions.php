<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumPostRevision;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumSettings;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ForumRevisions
{
    public static function record(ForumProfile $profile, ForumThread $thread, ForumPost $post): void
    {
        $limit = ForumSettings::int('revision_limit');
        if ($limit <= 0) {
            return;
        }
        ForumPostRevision::query()->create([
            'post_id' => $post->id,
            'customer_id' => $profile->customer_id,
            'title' => $post->is_first ? $thread->title : null,
            'body' => (string) $post->body,
        ]);

        $cutoff = ForumPostRevision::query()
            ->where('post_id', $post->id)
            ->orderByDesc('id')
            ->skip($limit - 1)
            ->value('id');
        if ($cutoff !== null) {
            ForumPostRevision::query()->where('post_id', $post->id)->where('id', '<', $cutoff)->delete();
        }
    }

    public static function canView(ForumProfile $profile, ForumPost $post, ForumThread $thread): bool
    {
        if ($profile->isBanned() || ! ForumAccess::canOpenThread($profile, $thread)) {
            return false;
        }
        $board = ForumBoards::find((int) $thread->board_id);
        if ($board && ForumAccess::isModerator($profile, $board)) {
            return true;
        }

        return $post->isOwnedBy((int) $profile->customer_id) && ForumAccess::canReadBody($profile, $thread);
    }

    /** @return LengthAwarePaginator<int, ForumPostRevision> */
    public static function list(ForumPost $post): LengthAwarePaginator
    {
        return ForumPostRevision::query()
            ->where('post_id', $post->id)
            ->with('editor.forumProfile')
            ->orderByDesc('id')
            ->paginate(10);
    }

    /**
     * @param  list<int>  $postIds
     * @return list<int>
     */
    public static function postsWithRevisions(array $postIds): array
    {
        if ($postIds === []) {
            return [];
        }

        return ForumPostRevision::query()
            ->whereIn('post_id', $postIds)
            ->distinct()
            ->pluck('post_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
