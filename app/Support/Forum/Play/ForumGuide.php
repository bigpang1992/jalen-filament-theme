<?php

declare(strict_types=1);

namespace App\Support\Forum\Play;

use App\Enums\Forum\ForumGuideTab;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumFeed;
use Illuminate\Database\Eloquent\Builder;

final class ForumGuide
{
    public const PER_PAGE = 20;

    /** @return list<ForumGuideTab> */
    public static function tabs(): array
    {
        $tabs = [];
        foreach (ForumGuideTab::cases() as $tab) {
            if ($tab !== ForumGuideTab::Bounty || ForumBounties::isEnabled()) {
                $tabs[] = $tab;
            }
        }

        return $tabs;
    }

    public static function tab(mixed $value): ForumGuideTab
    {
        $tab = is_string($value) ? ForumGuideTab::tryFrom($value) : null;

        return $tab !== null && in_array($tab, self::tabs(), true) ? $tab : ForumGuideTab::Latest;
    }

    /** @return Builder<ForumThread> */
    public static function query(?ForumProfile $profile, ForumGuideTab $tab): Builder
    {
        $query = ForumFeed::visible($profile);

        return match ($tab) {
            ForumGuideTab::Latest => ForumFeed::sort($query, ForumFeed::SORT_LATEST),
            ForumGuideTab::New => ForumFeed::sort($query, ForumFeed::SORT_NEW),
            ForumGuideTab::Hot => ForumFeed::sort($query, ForumFeed::SORT_HOT),
            ForumGuideTab::Digest => ForumFeed::sort($query, ForumFeed::SORT_DIGEST),
            ForumGuideTab::Bounty => ForumFeed::sort($query->where('bounty', '>', 0)->whereNull('bounty_closed_at'), ForumFeed::SORT_NEW),
        };
    }
}
