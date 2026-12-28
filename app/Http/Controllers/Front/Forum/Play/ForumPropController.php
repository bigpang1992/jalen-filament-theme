<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum\Play;

use App\Enums\Forum\ForumHighlightColor;
use App\Http\Controllers\Front\Forum\ForumController;
use App\Models\Forum\ForumProp;
use App\Models\Forum\ForumPropLog;
use App\Models\Forum\ForumUserProp;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\Play\ForumProps;
use App\Support\Forum\Play\Props\PropEffects;
use App\Support\Mobile\FrontView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ForumPropController extends ForumController
{
    public function index(): View
    {
        abort_unless(ForumProps::isEnabled(), 404);
        $profile = ForumProfiles::current();
        $props = ForumProp::query()->active()->orderBy('sort')->orderBy('id')->paginate(24);

        return FrontView::page('front.forum.play.props', [
            'props' => $props,
            'profile' => $profile,
            'owned' => $profile
                ? ForumUserProp::query()->where('customer_id', $profile->customer_id)->pluck('qty', 'prop_id')->all()
                : [],
        ]);
    }

    public function buy(Request $request, string $locale, int $id): RedirectResponse
    {
        $data = $request->validate([
            'qty' => ['required', 'integer', 'min:1', 'max:'.ForumProps::MAX_QTY],
            'token' => ['required', 'string', 'max:120'],
        ]);
        ForumProps::buy($this->profile(), $id, (int) $data['qty'], $data['token']);

        return redirect()->route('front.forum.props')->with('forum_ok', __('forum_play.prop_bought'));
    }

    public function mine(): View
    {
        abort_unless(ForumProps::isEnabled(), 404);
        $profile = $this->profile();
        $bag = ForumProps::bag((int) $profile->customer_id);
        $needsThreads = $bag->contains(fn (ForumUserProp $item): bool => PropEffects::of($item->prop)?->target()->needsThread() ?? false);

        return FrontView::page('front.forum.play.my-props', [
            'profile' => $profile,
            'bag' => $bag,
            'threads' => $needsThreads ? ForumProps::usableThreads($profile) : [],
            'logs' => ForumPropLog::query()->with('prop')->where('customer_id', $profile->customer_id)->orderByDesc('id')->paginate(15),
        ]);
    }

    public function use(Request $request, string $locale, int $id): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:120'],
            'thread_id' => ['nullable', 'integer', 'min:1'],
            'color' => ['nullable', Rule::in(ForumHighlightColor::values())],
            'username' => ['nullable', 'string', 'max:20'],
        ]);
        ForumProps::use(
            $this->profile(),
            $id,
            $data['token'],
            isset($data['thread_id']) ? (int) $data['thread_id'] : null,
            $data['color'] ?? null,
            $data['username'] ?? null,
        );

        return back()->with('forum_ok', __('forum_play.prop_used'));
    }
}
