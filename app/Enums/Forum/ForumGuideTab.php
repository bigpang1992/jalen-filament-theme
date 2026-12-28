<?php

declare(strict_types=1);

namespace App\Enums\Forum;

enum ForumGuideTab: string
{
    case Latest = 'latest';
    case New = 'new';
    case Hot = 'hot';
    case Digest = 'digest';
    case Bounty = 'bounty';

    public function label(): string
    {
        return (string) __('forum_play.guide_'.$this->value);
    }
}
