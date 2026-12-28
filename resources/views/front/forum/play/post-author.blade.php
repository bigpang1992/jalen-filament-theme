@php $authorMedals = $play['medals'][(int) $post->customer_id] ?? null; @endphp
@if ($authorMedals && $authorMedals->isNotEmpty())
    <a class="jf-forum-medals jf-forum-medals--compact" href="{{ route('front.forum.medals') }}" aria-label="{{ __('front.forum.nav_medals') }}">
        @foreach ($authorMedals->take(6) as $medal)
            @include('front.forum.play.medal-icon', ['medal' => $medal, 'size' => ''])
        @endforeach
        @if ($authorMedals->count() > 6)
            <span class="jf-forum-meta" title="{{ __('forum_play.more_medals', ['n' => $authorMedals->count() - 6]) }}">+{{ $authorMedals->count() - 6 }}</span>
        @endif
    </a>
@endif
