<?php

declare(strict_types=1);

namespace App\Support\Forum\Play\Props;

use App\Enums\Forum\ForumPropTarget;

final class StickyEffect implements PropEffect
{
    public function target(): ForumPropTarget
    {
        return ForumPropTarget::Thread;
    }

    public function isTimed(): bool
    {
        return true;
    }

    public function apply(PropUsage $usage): string
    {
        $thread = $usage->requireThread();
        $until = $usage->extend($thread->sticky_until);
        $thread->forceFill(['sticky_until' => $until])->save();

        return $until->format('Y-m-d H:i');
    }
}
