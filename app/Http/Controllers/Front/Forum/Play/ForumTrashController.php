<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum\Play;

use App\Http\Controllers\Front\Forum\ForumController;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\Play\ForumTrash;
use App\Support\Mobile\FrontView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ForumTrashController extends ForumController
{
    public function index(Request $request): View
    {
        $ids = ForumAccess::managedBoardIds($this->profile());
        abort_if($ids === [], 403);
        $tab = $request->query('tab') === ForumTrash::REPLIES ? ForumTrash::REPLIES : ForumTrash::THREADS;

        return FrontView::page('front.forum.play.trash', [
            'tab' => $tab,
            'items' => ForumTrash::listing($ids, $tab)->paginate(20)->appends(['tab' => $tab]),
        ]);
    }

    public function act(Request $request, string $locale, int $id): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in([ForumTrash::RESTORE, ForumTrash::PURGE])],
            'confirm' => ['accepted_if:action,'.ForumTrash::PURGE],
        ]);
        ForumTrash::moderate($this->profile(), $id, $data['action']);

        return back()->with('forum_ok', __('forum_play.trash_done_'.$data['action']));
    }
}
