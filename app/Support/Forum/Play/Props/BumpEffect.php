<?php

declare(strict_types=1);

namespace App\Support\Forum\Play\Props;

use App\Enums\Forum\ForumPropTarget;
use App\Models\Forum\ForumBoard;

final class BumpEffect implements PropEffect
{
    public function target(): ForumPropTarget
    {
        return ForumPropTarget::Thread;
    }

    public function isTimed(): bool
    {
        return false;
    }

    public function apply(PropUsage $usage): string
    {
        $thread = $usage->requireThread();
        $now = now();
        $thread->forceFill(['last_posted_at' => $now])->save();
        ForumBoard::query()->whereKey($thread->board_id)->update([
            'last_thread_id' => $thread->id,
            'last_posted_at' => $now,
        ]);

        return $now->format('Y-m-d H:i');
    }
}
