@php
    $totalVotes = (int) $poll->sum('votes');
    $canVote = $profile && ! $votedOption && $thread->isPublished() && ! $thread->is_closed;
@endphp
<section class="jf-forum-panel jf-forum-poll">
    <h2>{{ __('front.forum.poll') }}</h2>
    <form method="post" action="{{ route('front.forum.vote', ['id' => $thread->id]) }}">
        @csrf
        @foreach ($poll as $option)
            @php $percent = $totalVotes > 0 ? (int) round($option->votes * 100 / $totalVotes) : 0; @endphp
            <label class="jf-forum-poll__row {{ (int) $votedOption === (int) $option->id ? 'is-on' : '' }}">
                @if ($canVote)<input type="radio" name="option_id" value="{{ $option->id }}" required>@endif
                <span class="jf-forum-poll__label">{{ $option->label }}</span>
                <span class="jf-forum-poll__bar"><i style="width: {{ $percent }}%"></i></span>
                <span class="jf-forum-meta">{{ $option->votes }} · {{ $percent }}%</span>
            </label>
        @endforeach
        @if ($canVote)
            <button class="jf-forum-btn jf-forum-btn--sm" type="submit">{{ __('front.forum.vote') }}</button>
        @endif
    </form>
</section>
