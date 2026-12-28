<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum\Play;

use App\Http\Controllers\Front\Forum\ForumController;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\Play\ForumGuide;
use App\Support\Mobile\FrontView;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForumGuideController extends ForumController
{
    public function index(Request $request): View
    {
        $tab = ForumGuide::tab($request->query('tab'));

        return FrontView::page('front.forum.play.guide', [
            'tab' => $tab,
            'tabs' => ForumGuide::tabs(),
            'threads' => ForumGuide::query(ForumProfiles::current(), $tab)
                ->paginate(ForumGuide::PER_PAGE)
                ->appends(['tab' => $tab->value]),
        ]);
    }
}
