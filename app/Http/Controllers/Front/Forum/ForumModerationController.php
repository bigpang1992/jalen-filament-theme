<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum;

use App\Models\Forum\ForumModerationLog;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumModeration;
use App\Support\Forum\Play\ForumBulkModeration;
use App\Support\Mobile\FrontView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ForumModerationController extends ForumController
{
    public function index(): View
    {
        $ids = ForumAccess::managedBoardIds($this->profile());
        abort_if($ids === [], 403);

        return FrontView::page('front.forum.moderate', [
            'queue' => ForumPost::query()
                ->where('status', ForumThread::PENDING)
                ->whereHas('thread', fn ($query) => $query->whereIn('board_id', $ids)->where('status', '!=', ForumThread::DELETED))
                ->with(['thread', 'author.forumProfile'])
                ->orderBy('created_at')
                ->paginate(20),
            'logs' => ForumModerationLog::query()->with(['thread', 'customer.forumProfile'])->whereIn('board_id', $ids)->latest()->limit(20)->get(),
        ]);
    }

    public function thread(Request $request, string $locale, int $id): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(ForumModeration::THREAD_ACTIONS)],
            'reason' => ['nullable', 'string', 'max:255'],
            'target_board_id' => ['nullable', 'integer'],
        ]);
        $thread = $this->findThread($id);
        ForumModeration::moderateThread(
            $this->profile(),
            $thread,
            $data['action'],
            $data['reason'] ?? null,
            isset($data['target_board_id']) ? (int) $data['target_board_id'] : null,
        );

        $target = $data['action'] === ForumModeration::DELETE ? redirect()->route('front.forum.index') : back();

        return $target->with('forum_ok', __('front.forum.moderated'));
    }

    public function post(Request $request, string $locale, int $id): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(ForumModeration::POST_ACTIONS)],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $post = $this->findPost($id);
        ForumModeration::moderatePost($this->profile(), $post, $data['action'], $data['reason'] ?? null);

        return back()->with('forum_ok', __('front.forum.moderated'));
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $this->bulkInput($request, ForumBulkModeration::BOARD_ACTIONS);
        $count = ForumBulkModeration::threads(
            $this->profile(),
            $data['ids'],
            $data['action'],
            $data['reason'] ?? null,
            isset($data['target_board_id']) ? (int) $data['target_board_id'] : null,
        );

        return back()->with('forum_ok', __('forum_play.bulk_done', ['n' => $count]));
    }

    public function review(Request $request): RedirectResponse
    {
        $data = $this->bulkInput($request, ForumBulkModeration::REVIEW_ACTIONS);
        $count = ForumBulkModeration::review($this->profile(), $data['ids'], $data['action'], $data['reason'] ?? null);

        return back()->with('forum_ok', __('forum_play.bulk_done', ['n' => $count]));
    }

    /**
     * @param  list<string>  $actions
     * @return array<string, mixed>
     */
    private function bulkInput(Request $request, array $actions): array
    {
        abort_if(ForumAccess::managedBoardIds($this->profile()) === [], 403);

        return $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:'.ForumBulkModeration::LIMIT],
            'ids.*' => ['required', 'integer', 'min:1'],
            'action' => ['required', Rule::in($actions)],
            'reason' => ['nullable', 'string', 'max:255'],
            'target_board_id' => ['nullable', 'integer', 'required_if:action,'.ForumModeration::MOVE],
        ], ['ids.required' => __('forum_play.error_bulk_size', ['n' => ForumBulkModeration::LIMIT])]);
    }
}
