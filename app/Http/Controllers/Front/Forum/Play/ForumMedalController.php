<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum\Play;

use App\Http\Controllers\Front\Forum\ForumController;
use App\Models\Forum\ForumMedal;
use App\Models\Forum\ForumUserMedal;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\Play\ForumMedals;
use App\Support\Forum\Play\Medals\MedalConditions;
use App\Support\Mobile\FrontView;
use Illuminate\View\View;

class ForumMedalController extends ForumController
{
    public function index(): View
    {
        abort_unless(ForumMedals::isEnabled(), 404);
        $profile = ForumProfiles::current();
        $medals = ForumMedal::query()->active()->withCount('holders')->orderBy('sort')->orderBy('id')->paginate(48);
        $page = $medals->getCollection();

        return FrontView::page('front.forum.play.medals', [
            'medals' => $medals,
            'profile' => $profile,
            'owned' => $profile && $page->isNotEmpty()
                ? ForumUserMedal::query()->held()
                    ->where('customer_id', $profile->customer_id)
                    ->whereIn('medal_id', $page->modelKeys())
                    ->pluck('medal_id')
                    ->map(fn ($id): int => (int) $id)
                    ->all()
                : [],
            'progress' => $profile ? MedalConditions::measureAll($profile, $page) : [],
        ]);
    }
}
