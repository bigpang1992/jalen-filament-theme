<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum\Content;

use App\Http\Controllers\Front\Forum\ForumController;
use App\Support\Forum\Content\ForumContentInput;
use App\Support\Forum\Content\ForumDrafts;
use App\Support\Forum\ForumImageJanitor;
use App\Support\Forum\ForumImages;
use App\Support\Mobile\FrontView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForumDraftController extends ForumController
{
    public function index(): View
    {
        return FrontView::page('front.forum.content.drafts', [
            'drafts' => ForumDrafts::list($this->profile()),
            'limit' => ForumDrafts::limit(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $profile = $this->profile();
        $data = $request->validate([
            'draft_id' => ['nullable', 'integer', 'min:1'],
            'board_id' => ['nullable', 'integer'],
            'title' => ['nullable', 'string', 'max:120'],
            'body' => ['nullable', 'string', 'max:'.ForumDrafts::BODY_MAX],
            'tags' => ['nullable', 'string', 'max:800'],
            'read_exp' => ['nullable', 'integer', 'min:0', 'max:'.ForumContentInput::EXP_MAX],
            'type_id' => ['nullable', 'integer'],
            'product_id' => ['nullable', 'integer'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'preview' => ['nullable', 'string', 'max:2000'],
            'poll' => ['nullable', 'string', 'max:1000'],
            'images' => ['nullable', 'array', 'max:'.ForumImages::MAX_FILES],
            'images.*' => ForumImages::rules(),
        ]);

        $draftId = isset($data['draft_id']) ? (int) $data['draft_id'] : null;
        abort_if($draftId !== null && ForumDrafts::find($profile, $draftId) === null, 404);
        $files = $request->file('images', []);
        $files = is_array($files) ? array_values($files) : [];
        if ($files !== [] && $draftId === null) {
            ForumDrafts::assertCanCreate($profile);
        }
        $data['body'] = ForumImages::appendTo($profile, (string) ($data['body'] ?? ''), $files);

        $draft = ForumImageJanitor::guard((int) $profile->customer_id, $data['body'], $files !== [], fn () => ForumDrafts::save($profile, $data, $draftId));

        return redirect()->route('front.forum.create', ['draft' => $draft->id])->with('forum_ok', __('forum_content.draft_saved'));
    }

    public function destroy(string $locale, int $id): RedirectResponse
    {
        abort_unless(ForumDrafts::delete($this->profile(), $id), 404);

        return redirect()->route('front.forum.my.drafts')->with('forum_ok', __('forum_content.draft_deleted'));
    }
}
