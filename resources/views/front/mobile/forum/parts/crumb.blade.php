<nav class="jf-m-forum-crumb" aria-label="{{ __('front.forum.nav_forum') }}">
    <a href="{{ route('front.forum.index') }}">{{ __('front.forum.nav_forum') }}</a>
    @foreach ($chain as $node)
        <x-m::icon name="next" size="12" />
        <a href="{{ route('front.forum.board', ['slug' => $node->slug]) }}">{{ \App\Support\Forum\ForumBoards::label($node) }}</a>
    @endforeach
</nav>
