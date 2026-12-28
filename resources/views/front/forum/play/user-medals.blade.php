@php $userMedals = $play['medals'] ?? collect(); @endphp
@if ($userMedals->isNotEmpty())
    <ul class="jf-forum-medals" aria-label="{{ __('front.forum.nav_medals') }}">
        @foreach ($userMedals as $medal)
            <li>
                @include('front.forum.play.medal-icon', ['medal' => $medal, 'size' => ''])
                <span>{{ $medal->label() }}</span>
            </li>
        @endforeach
    </ul>
@endif
