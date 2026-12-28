@if ($interactive && ! $mine && ($play['canRate'] ?? false) && ! in_array((int) $post->customer_id, $blockedIds, true))
    @if (in_array((int) $post->id, $play['rated'], true))
        <span class="jf-forum-meta">{{ __('forum_play.already_rated') }}</span>
    @else
        <details class="jf-forum-report jf-forum-rate">
            <summary class="jf-forum-link">{{ __('forum_play.rate') }}</summary>
            <form class="jf-forum-form" method="post" action="{{ route('front.forum.rate', ['id' => $post->id]) }}">
                @csrf
                <input type="number" name="score" value="1" min="1" max="{{ $play['ratingMax'] }}" required aria-label="{{ __('forum_play.score') }}">
                <input type="text" name="reason" maxlength="120" placeholder="{{ __('forum_play.rate_reason') }}" aria-label="{{ __('forum_play.rate_reason') }}">
                <button class="jf-forum-btn jf-forum-btn--sm" type="submit">{{ __('front.forum.submit') }}</button>
            </form>
        </details>
    @endif
@endif
@if ($interactive && ! $mine && ! $post->is_first && ($play['canSettleBounty'] ?? false))
    <form method="post" action="{{ route('front.forum.bounty.accept', ['id' => $post->id]) }}" data-forum-confirm="{{ __('forum_play.confirm_accept', ['n' => $thread->bounty]) }}">
        @csrf
        <button class="jf-forum-link is-on" type="submit">{{ __('forum_play.bounty_accept') }}</button>
    </form>
@endif
