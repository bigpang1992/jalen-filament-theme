<?php

declare(strict_types=1);

namespace App\Support\Forum\Play\Props;

use App\Enums\Forum\ForumHighlightColor;
use App\Enums\Forum\ForumPropTarget;
use App\Support\Forum\ForumAccess;

final class HighlightEffect implements PropEffect
{
    public function target(): ForumPropTarget
    {
        return ForumPropTarget::ThreadColor;
    }

    public function isTimed(): bool
    {
        return true;
    }

    public function apply(PropUsage $usage): string
    {
        $thread = $usage->requireThread();
        $color = ForumHighlightColor::tryFrom((string) $usage->color) ?? ForumAccess::fail('forum_play.error_color');
        $until = $usage->extend($thread->highlight_until);
        $thread->forceFill(['highlight_until' => $until, 'highlight_color' => $color->value])->save();

        return $color->value.' '.$until->format('Y-m-d H:i');
    }
}
