@php $quickProps = $play['props'] ?? collect(); @endphp
@if ($quickProps->isNotEmpty())
    <details class="jf-forum-mod">
        <summary>{{ __('forum_play.use_prop') }}</summary>
        <div class="jf-forum-quickprops">
            @foreach ($quickProps as $item)
                @include('front.forum.play.prop-use', ['item' => $item, 'fixedThread' => $thread])
            @endforeach
        </div>
    </details>
@endif
