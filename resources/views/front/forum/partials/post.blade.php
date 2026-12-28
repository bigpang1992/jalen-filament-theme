@php
    use App\Support\Forum\Content\ForumContentHooks;
    use App\Support\Forum\ForumContent;
    use App\Support\Forum\ForumLayout;
    use App\Support\Forum\ForumProfiles;
@endphp
<article class="jf-forum-panel jf-forum-post" id="p{{ $post->id }}">
    <aside class="jf-forum-post__author">
        <a class="jf-forum-avatar jf-forum-avatar--lg" href="{{ route('front.forum.user', ['id' => $post->customer_id]) }}" aria-hidden="true" tabindex="-1">{{ ForumLayout::initial($postAuthor) }}</a>
        <a class="jf-forum-post__name" href="{{ route('front.forum.user', ['id' => $post->customer_id]) }}">{{ $postAuthor }}</a>
        @if ($authorProfile?->group)
            <span class="jf-forum-tag">{{ $authorProfile->group->t('name', $authorProfile->group->name) }}</span>
        @endif
        @if ($authorProfile)
            <span class="jf-forum-meta">{{ __('front.forum.exp') }} {{ $authorProfile->exp }}</span>
        @endif
        @includeIf('front.forum.play.post-author')
    </aside>
    <div class="jf-forum-post__main">
        <header class="jf-forum-post__head">
            <span class="jf-forum-meta">
                {{ $post->created_at?->format('Y-m-d H:i') }}
                @if ($post->edited_at) · {{ __('front.forum.edited') }}@endif
                @unless ($post->isPublished()) <span class="jf-forum-tag jf-forum-tag--warn">{{ __('front.forum.status_'.$post->status) }}</span>@endunless
            </span>
            <a class="jf-forum-post__floor" href="#p{{ $post->id }}">#{{ $post->floor }}</a>
        </header>
        @if ($post->quoted && $post->quoted->isPublished() && ! in_array((int) $post->quoted->customer_id, $blockedIds, true))
            <blockquote class="jf-forum-quote">
                <b>{{ ForumProfiles::displayName($post->quoted->author) }}</b>
                <p>{{ ForumContent::plain($post->quoted->body, 160) }}</p>
            </blockquote>
        @endif
        @if (! $post->is_first && in_array((int) $post->customer_id, $blockedIds, true))
            <p class="jf-forum-meta">{{ __('front.forum.blocked_post') }}</p>
        @else
            <div class="jf-forum-content">{!! ForumContentHooks::renderPost($post, $thread, $profile) !!}</div>
            @includeIf('front.forum.content.post-extra')
            @includeIf('front.forum.play.post-extra')
        @endif
        @if (filled($authorProfile?->signature))
            <p class="jf-forum-signature">{{ $authorProfile->signature }}</p>
        @endif
        <footer class="jf-forum-post__foot">
            @if ($interactive && ! $mine)
                <form method="post" action="{{ route('front.forum.like', ['id' => $post->id]) }}">
                    @csrf
                    <button class="jf-forum-link {{ in_array((int) $post->id, $liked, true) ? 'is-on' : '' }}" type="submit">{{ __('front.forum.like') }} {{ $post->like_count }}</button>
                </form>
            @else
                <span class="jf-forum-meta">{{ __('front.forum.like') }} {{ $post->like_count }}</span>
            @endif
            @if ($canReply && $post->isPublished())
                <a class="jf-forum-link" href="#reply" data-forum-quote="{{ $post->id }}" data-forum-author="{{ $postAuthor }}">{{ __('front.forum.quote') }}</a>
            @endif
            @include('front.forum.partials.post-actions')
        </footer>
    </div>
</article>
