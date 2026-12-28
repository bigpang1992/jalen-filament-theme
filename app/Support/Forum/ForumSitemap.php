<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumThread;
use App\Support\AppModules;
use App\Support\TableExists;

final class ForumSitemap
{
    private const THREAD_LIMIT = 1000;

    /** @return list<array{0: string, 1: array<string, mixed>, 2: mixed}> */
    public static function pages(): array
    {
        if (! AppModules::hasForum() || ! TableExists::has('forum_boards')) {
            return [];
        }

        $pages = [['front.forum.shop', [], null]];
        if (! ForumSettings::bool('guest_can_view')) {
            return $pages;
        }

        $pages[] = ['front.forum.index', [], null];
        $ids = ForumBoards::publicIds();
        foreach ($ids as $id) {
            $board = ForumBoards::find($id);
            $pages[] = ['front.forum.board', ['slug' => $board->slug], $board];
        }

        $threads = ForumThread::query()
            ->published()
            ->whereIn('board_id', $ids)
            ->where('read_exp', 0)
            ->orderByDesc('last_posted_at')
            ->limit(self::THREAD_LIMIT)
            ->pluck('id');
        foreach ($threads as $id) {
            $pages[] = ['front.forum.thread', ['id' => $id], null];
        }

        return $pages;
    }
}
