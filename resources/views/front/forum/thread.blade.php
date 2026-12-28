@extends('front.layouts.app')

@php
    use App\Support\Forum\ForumContent;
    use App\Support\Forum\ForumProfiles;
@endphp

@section('content')
<div class="jf-container jf-forum-page">
    @include('front.forum.partials.flash')
    @include('front.forum.partials.crumb')

    <section class="jf-forum-panel jf-forum-topic">
        <div class="jf-forum-topic__tags">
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
        <div class="jf-forum-topic__bar">
            <p class="jf-forum-meta">
                <a href="{{ route('front.forum.user', ['id' => $thread->customer_id]) }}">{{ ForumProfiles::displayName($thread->author) }}</a>
                · {{ $thread->created_at?->format('Y-m-d H:i') }}
                · {{ $thread->view_count }} {{ __('front.forum.views') }}
                · {{ $thread->reply_count }} {{ __('front.forum.replies') }}
            </p>
            @if ($profile && $thread->isPublished())
                <form method="post" action="{{ route('front.forum.favorite', ['id' => $thread->id]) }}">
                    @csrf
                    <button class="jf-forum-btn jf-forum-btn--sm jf-forum-btn--ghost {{ $favorited ? 'is-on' : '' }}" type="submit">
                        {{ __($favorited ? 'front.forum.unfavorite' : 'front.forum.favorite') }} · {{ $thread->favorite_count }}
                    </button>
                </form>
            @endif
        </div>
        @includeIf('front.forum.play.thread-actions')
        @includeIf('front.forum.commerce.thread-actions')
        @if ($isModerator)
            @include('front.forum.partials.moderation')
        @endif
    </section>

    @if ($product)
        <section class="jf-forum-panel jf-forum-linked">
            <p class="jf-forum-kicker">{{ __('front.forum.linked_product') }}</p>
            @include('front.forum.partials.product', ['product' => $product])
        </section>
    @endif

    @if (! $readLocked && $thread->isPaid() && filled($thread->preview))
        <section class="jf-forum-panel jf-forum-preview">
            <p class="jf-forum-kicker">{{ __('front.forum.preview') }}</p>
            <div class="jf-forum-content">{!! ForumContent::render($thread->preview) !!}</div>
        </section>
    @endif

    @if ($readLocked)
        @include('front.forum.content.read-locked')
    @elseif (! $canRead)
        <section class="jf-forum-panel jf-forum-paywall">
            <h2>{{ __('front.forum.locked_title') }}</h2>
            <p>{{ __('front.forum.locked_lead') }}</p>
            <p class="jf-forum-paywall__price">@money($thread->price)</p>
            @if ($thread->paid_unlisted)
                <p class="jf-forum-meta">{{ __('front.forum.paid_unlisted') }}</p>
            @elseif ($profile)
                <form method="post" action="{{ route('front.forum.buy', ['id' => $thread->id]) }}">
                    @csrf
                    <button class="jf-forum-btn" type="submit">{{ __('front.forum.buy_unlock') }}</button>
                </form>
            @else
                <a class="jf-forum-btn" href="{{ route('front.shop.login') }}">{{ __('front.forum.login_to_buy') }}</a>
            @endif
            <p class="jf-forum-meta"><a href="{{ route('front.forum.membership') }}">{{ __('front.forum.view_plans') }}</a></p>
        </section>
    @else
        @includeIf('front.forum.play.thread-panel')
        @if ($poll->isNotEmpty())
            @include('front.forum.partials.poll')
        @endif

        @foreach ($posts as $post)
            @include('front.forum.partials.post', ['post' => $post])
        @endforeach
        <div class="jf-forum-pager">{{ $posts->links() }}</div>

        @if ($canReply)
            <section class="jf-forum-panel jf-forum-reply" id="reply">
                <h2>{{ __('front.forum.reply') }}</h2>
                <form class="jf-forum-form" method="post" action="{{ route('front.forum.reply', ['id' => $thread->id]) }}" enctype="multipart/form-data" data-forum-reply>
                    @csrf
                    <input type="hidden" name="quote_id" value="{{ old('quote_id') }}">
                    <p class="jf-forum-quoting" data-forum-quoting hidden>
                        {{ __('front.forum.quoting') }} <b></b>
                        <button type="button" data-forum-unquote>{{ __('front.forum.cancel') }}</button>
                    </p>
                    <textarea name="body" rows="6" maxlength="20000" required aria-label="{{ __('front.forum.reply') }}" placeholder="{{ __('front.forum.reply_placeholder') }}">{{ old('body') }}</textarea>
                    @include('front.forum.partials.upload')
                    @includeIf('front.forum.content.reply-fields', ['post' => null])
                    <button class="jf-forum-btn" type="submit">{{ __('front.forum.submit_reply') }}</button>
                </form>
            </section>
        @elseif (! $profile && $thread->isPublished() && ! $thread->is_closed)
            <section class="jf-forum-panel jf-forum-empty">
                <a class="jf-forum-btn" href="{{ route('front.shop.login') }}">{{ __('front.forum.login_to_reply') }}</a>
            </section>
        @elseif ($thread->is_closed)
            <section class="jf-forum-panel jf-forum-empty">{{ __('front.forum.error_closed') }}</section>
        @endif
    @endif
</div>
@endsection
