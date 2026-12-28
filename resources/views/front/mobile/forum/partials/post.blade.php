@php
    use App\Support\Forum\Content\ForumContentHooks;
    use App\Support\Forum\ForumContent;
    use App\Support\Forum\ForumLayout;
    use App\Support\Forum\ForumProfiles;

    $authorUrl = route('front.forum.user', ['id' => $post->customer_id]);
@endphp
<article class="jf-m-card jf-m-forum-post{{ $post->is_first ? ' jf-m-forum-post--first' : '' }}" id="p{{ $post->id }}">
    <header class="jf-m-forum-post__head">
        <a class="jf-m-avatar" href="{{ $authorUrl }}" aria-hidden="true" tabindex="-1">{{ ForumLayout::initial($postAuthor) }}</a>
        <div class="jf-m-forum-post__who">
            <a class="jf-m-forum-post__name" href="{{ $authorUrl }}">{{ $postAuthor }}</a>
            <div class="jf-m-forum-post__badges">
                @if ($authorProfile?->group)
                    <span class="jf-forum-tag">{{ $authorProfile->group->t('name', $authorProfile->group->name) }}</span>
                @endif
                @if ($authorProfile)
                    <span class="jf-m-muted">{{ __('front.forum.exp') }} {{ $authorProfile->exp }}</span>
                @endif
                @includeIf('front.forum.play.post-author')
            </div>
            <p class="jf-m-forum-post__time">
                {{ $post->created_at?->format('Y-m-d H:i') }}
                @if ($post->edited_at) · {{ __('front.forum.edited') }}@endif
                @unless ($post->isPublished()) <span class="jf-forum-tag jf-forum-tag--warn">{{ __('front.forum.status_'.$post->status) }}</span>@endunless
            </p>
        </div>
        <a class="jf-m-forum-post__floor" href="#p{{ $post->id }}">#{{ $post->floor }}</a>
    </header>

    @if ($post->quoted && $post->quoted->isPublished() && ! in_array((int) $post->quoted->customer_id, $blockedIds, true))
        <blockquote class="jf-m-forum-quote">
            <b>{{ ForumProfiles::displayName($post->quoted->author) }}</b>
            <p>{{ ForumContent::plain($post->quoted->body, 160) }}</p>
        </blockquote>
    @endif
    @if (! $post->is_first && in_array((int) $post->customer_id, $blockedIds, true))
        <p class="jf-m-muted">{{ __('front.forum.blocked_post') }}</p>
    @else
        <div class="jf-forum-content">{!! ForumContentHooks::renderPost($post, $thread, $profile) !!}</div>
        @includeIf('front.forum.content.post-extra')
        @includeIf('front.forum.play.post-extra')
    @endif
    @if (filled($authorProfile?->signature))
        <p class="jf-m-forum-signature">{{ $authorProfile->signature }}</p>
    @endif

    <footer class="jf-m-forum-post__foot">
        @if ($interactive && ! $mine)
            <form method="post" action="{{ route('front.forum.like', ['id' => $post->id]) }}">
                @csrf
                <button class="jf-m-forum-act{{ in_array((int) $post->id, $liked, true) ? ' is-on' : '' }}" type="submit" aria-pressed="{{ in_array((int) $post->id, $liked, true) ? 'true' : 'false' }}">
                    <x-m::icon name="heart" size="18" />{{ __('front.forum.like') }} {{ $post->like_count }}
                </button>
            </form>
        @else
            <span class="jf-m-forum-act jf-m-forum-act--static"><x-m::icon name="heart" size="18" />{{ __('front.forum.like') }} {{ $post->like_count }}</span>
        @endif
        @if ($canReply && $post->isPublished())
            <a class="jf-m-forum-act" href="#reply" data-forum-quote="{{ $post->id }}" data-forum-author="{{ $postAuthor }}"><x-m::icon name="chat" size="18" />{{ __('front.forum.quote') }}</a>
        @endif
        @if ($profile)
            <x-m::sheet class="jf-m-forum-postmore" :label="__('front_mobile_forum.post_actions')" icon="menu">
                <div class="jf-m-forum-postactions">@include('front.forum.partials.post-actions')</div>
            </x-m::sheet>
        @endif
    </footer>
</article>
