@php
    use App\Support\Forum\ForumLayout;
    use App\Support\Forum\ForumProfiles;

    $topicAuthor = ForumProfiles::displayName($thread->author);
@endphp
<section class="jf-m-card jf-m-forum-topic">
    <div class="jf-m-forum-tags">
        @if ($thread->isPinned())<span class="jf-forum-tag jf-forum-tag--sticky">{{ __('front.forum.sticky') }}</span>@endif
        @if ($thread->is_digest)<span class="jf-forum-tag jf-forum-tag--digest">{{ __('front.forum.digest') }}</span>@endif
        @if ($thread->isPaid())<span class="jf-forum-tag jf-forum-tag--paid">{{ __('front.forum.paid') }} @money($thread->price)</span>@endif
        @if ($thread->is_closed)<span class="jf-forum-tag">{{ __('front.forum.closed') }}</span>@endif
        @unless ($thread->isPublished())<span class="jf-forum-tag jf-forum-tag--warn">{{ __('front.forum.status_'.$thread->status) }}</span>@endunless
        @if ($thread->type)<span class="jf-forum-tag jf-forum-tag--type">{{ $thread->type->t('name', $thread->type->name) }}</span>@endif
        @includeIf('front.forum.content.thread-tags')
        @includeIf('front.forum.play.thread-tags')
    </div>
    <h1 @if ($thread->isHighlighted()) class="jf-forum-hl jf-forum-hl--{{ $thread->highlight_color ?: 'red' }}" @endif>{{ $thread->title }}</h1>
    <div class="jf-m-forum-topic__meta">
        <a href="{{ route('front.forum.user', ['id' => $thread->customer_id]) }}"><span class="jf-m-avatar jf-m-avatar--xs" aria-hidden="true">{{ ForumLayout::initial($topicAuthor) }}</span>{{ $topicAuthor }}</a>
        <span>{{ $thread->created_at?->format('Y-m-d H:i') }}</span>
        <span><x-m::icon name="eye" size="14" />{{ $thread->view_count }} {{ __('front.forum.views') }}</span>
        <span><x-m::icon name="chat" size="14" />{{ $thread->reply_count }} {{ __('front.forum.replies') }}</span>
    </div>
    @if ($canFavorite && ! $hasActionBar)
        @include('front.mobile.forum.parts.favorite')
    @endif
    @includeIf('front.forum.play.thread-actions')
    @includeIf('front.forum.commerce.thread-actions')
    @if ($isModerator)
        @include('front.forum.partials.moderation')
    @endif
</section>
