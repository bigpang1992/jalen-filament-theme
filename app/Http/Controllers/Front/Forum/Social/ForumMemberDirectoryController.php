<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum\Social;

use App\Enums\Forum\ForumRankingMetric;
use App\Http\Controllers\Front\Forum\ForumController;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\Social\ForumPresence;
use App\Support\Forum\Social\ForumRanking;
use App\Support\Forum\Social\ForumSocialMembers;
use App\Support\Mobile\FrontView;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForumMemberDirectoryController extends ForumController
{
    public function online(): View
    {
        $this->authorizeBrowse();

        return FrontView::page('front.forum.social.online', [
            'members' => ForumPresence::paginate(),
            'minutes' => ForumSettings::int('online_minutes'),
        ]);
    }

    public function ranking(Request $request): View
    {
        $this->authorizeBrowse();
        $metric = ForumRankingMetric::fromInput($request->query('by'));

        return FrontView::page('front.forum.social.ranking', [
            'metric' => $metric,
            'members' => ForumRanking::paginate($metric),
        ]);
    }

    private function authorizeBrowse(): void
    {
        abort_unless(ForumSocialMembers::canBrowse(ForumProfiles::current()), 403, __('front.forum.error_no_permission'));
    }
}
