<?php

declare(strict_types=1);

namespace App\Support\Forum\Play\Props;

use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumProp;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumAccess;
use Carbon\CarbonInterface;

final readonly class PropUsage
{
    public function __construct(
        public ForumProfile $profile,
        public ForumProp $prop,
        public ?ForumThread $thread = null,
        public ?string $color = null,
        public ?string $username = null,
    ) {}

    public function requireThread(): ForumThread
    {
        return $this->thread ?? ForumAccess::fail('forum_play.error_thread_required');
    }

    /** 已生效的同类效果顺延，否则从现在开始计时。 */
    public function extend(?CarbonInterface $current): CarbonInterface
    {
        $hours = (int) $this->prop->duration_hours;
        if ($hours <= 0) {
            ForumAccess::fail('forum_play.error_prop_unavailable');
        }
        $base = $current !== null && $current->isFuture() ? $current->copy() : now();

        return $base->addHours($hours);
    }
}
