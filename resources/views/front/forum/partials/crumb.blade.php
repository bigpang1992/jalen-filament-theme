<nav class="jf-forum-crumb" aria-label="{{ __('front.forum.nav_forum') }}">
    <a href="{{ route('front.forum.index') }}">{{ __('front.forum.nav_forum') }}</a>
    @foreach ($chain as $node)
        <span aria-hidden="true">/</span>
        <a href="{{ route('front.forum.board', ['slug' => $node->slug]) }}">{{ \App\Support\Forum\ForumBoards::label($node) }}</a>
    @endforeach
</nav>
