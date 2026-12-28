<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum\Social;

use App\Http\Controllers\Front\Forum\ForumController;
use App\Models\Forum\ForumConversationMember;
use App\Models\Forum\ForumMessage;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\Social\ForumInbox;
use App\Support\Forum\Social\ForumMessagePolicy;
use App\Support\Forum\Social\ForumMessageReports;
use App\Support\Forum\Social\ForumMessaging;
use App\Support\Forum\Social\ForumSocialMembers;
use App\Support\Mobile\FrontView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForumMessageController extends ForumController
{
    public function index(): View
    {
        $profile = $this->profile();

        return FrontView::page('front.forum.social.messages', [
            'conversations' => ForumInbox::conversations((int) $profile->customer_id),
            'canSend' => ForumMessagePolicy::canSend($profile),
        ]);
    }

    public function show(string $locale, int $id): View
    {
        $profile = $this->profile();
        $me = (int) $profile->customer_id;
        abort_if($me === $id, 404);
        $peer = ForumSocialMembers::find($id);
        abort_unless($peer !== null, 404);

        $member = ForumInbox::membership($me, $id);
        abort_if(! $member && $peer->isBanned(), 404);
        if ($member) {
            ForumInbox::markRead($member);
        }
        $messages = $member ? ForumInbox::messages($member) : null;
        $received = $messages
            ? $messages->getCollection()->filter(fn (ForumMessage $m): bool => $m->sender_id !== $me)->map(fn (ForumMessage $m): int => (int) $m->id)->values()->all()
            : [];

        return FrontView::page('front.forum.social.conversation', [
            'me' => $me,
            'peer' => $peer,
            'member' => $member,
            'messages' => $messages,
            'reported' => ForumInbox::reportedAmong($me, $received),
            'denial' => ForumMessagePolicy::denial($profile, $peer),
        ]);
    }

    public function send(Request $request, string $locale, int $id): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:'.ForumMessaging::MAX_LENGTH]]);
        ForumMessaging::send($this->profile(), $id, $data['body']);

        return redirect()->route('front.forum.my.messages.show', ['id' => $id])->with('forum_ok', __('forum_social.sent'));
    }

    public function hide(string $locale, int $id): RedirectResponse
    {
        ForumInbox::hide($this->ownConversation($id));

        return redirect()->route('front.forum.my.messages')->with('forum_ok', __('forum_social.hidden'));
    }

    public function clear(string $locale, int $id): RedirectResponse
    {
        ForumInbox::clear($this->ownConversation($id));

        return redirect()->route('front.forum.my.messages.show', ['id' => $id])->with('forum_ok', __('forum_social.cleared'));
    }

    public function report(Request $request, string $locale, int $message): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:2', 'max:255']]);
        ForumMessageReports::report($this->profile(), $message, $data['reason']);

        return back()->with('forum_ok', __('forum_social.report_ok'));
    }

    private function ownConversation(int $peerId): ForumConversationMember
    {
        return ForumInbox::membership((int) $this->profile()->customer_id, $peerId)
            ?? ForumAccess::fail('forum_social.error_conversation_missing');
    }
}
