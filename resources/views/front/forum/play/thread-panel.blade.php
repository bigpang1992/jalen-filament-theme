@if ($thread->bounty > 0)
    @php $bountyAnswer = $play['bountyAnswer'] ?? null; @endphp
    <section class="jf-forum-panel jf-forum-bounty">
        <div>
            <p class="jf-forum-kicker">{{ __('forum_play.bounty') }}</p>
            @if ($thread->hasOpenBounty())
                <p class="jf-forum-strong">{{ __('forum_play.bounty_open', ['n' => $thread->bounty]) }}</p>
                @if ($play['canSettleBounty'] ?? false)
                    <p class="jf-forum-meta">{{ __('forum_play.bounty_owner_hint') }}</p>
                @endif
            @elseif ($bountyAnswer)
                <p class="jf-forum-strong">{{ __('forum_play.bounty_solved', ['n' => $thread->bounty, 'name' => \App\Support\Forum\ForumProfiles::displayName($bountyAnswer->author)]) }} · #{{ $bountyAnswer->floor }}</p>
            @else
                <p class="jf-forum-strong">{{ __('forum_play.bounty_closed') }}</p>
            @endif
        </div>
        @if ($play['canSettleBounty'] ?? false)
            <form method="post" action="{{ route('front.forum.bounty.cancel', ['id' => $thread->id]) }}" data-forum-confirm="{{ __('forum_play.confirm_cancel') }}">
                @csrf
                <button class="jf-forum-btn jf-forum-btn--sm jf-forum-btn--ghost" type="submit">{{ __('forum_play.bounty_cancel') }}</button>
            </form>
        @endif
    </section>
@endif
