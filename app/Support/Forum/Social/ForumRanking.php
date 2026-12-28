<?php

declare(strict_types=1);

namespace App\Support\Forum\Social;

use App\Enums\Forum\ForumRankingMetric;
use App\Models\Forum\ForumProfile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ForumRanking
{
    /** @return LengthAwarePaginator<int, ForumProfile> */
    public static function paginate(ForumRankingMetric $metric): LengthAwarePaginator
    {
        return ForumSocialMembers::publicListing()
            ->orderByDesc($metric->value)
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();
    }
}
