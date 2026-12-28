@if ($thread->bounty_post_id && (int) $thread->bounty_post_id === (int) $post->id)
    <p class="jf-forum-best"><span class="jf-forum-tag jf-forum-tag--bounty">{{ __('forum_play.best_answer') }}</span> {{ __('forum_play.credits_n', ['n' => $thread->bounty]) }}</p>
@endif
@php $postRatings = $play['ratings'][(int) $post->id] ?? null; @endphp
@if ($postRatings)
    <section class="jf-forum-ratings">
        <p class="jf-forum-strong">{{ __('forum_play.rating_summary', ['total' => $post->rating_total, 'count' => $post->rating_count]) }}</p>
        <ul>
            @foreach ($postRatings as $rating)
                <li>
                    <a href="{{ route('front.forum.user', ['id' => $rating->customer_id]) }}">{{ \App\Support\Forum\ForumProfiles::displayName($rating->customer) }}</a>
                    <b class="is-plus">+{{ $rating->score }}</b>
                    @if ($rating->reason)<span class="jf-forum-meta">{{ $rating->reason }}</span>@endif
                </li>
            @endforeach
        </ul>
    </section>
@endif
