@extends('front.mobile.layouts.app')

@php
    use App\Support\Forum\ForumBoards;
    use App\Support\Forum\ForumContent;

    $mobileBack = route('front.forum.board', ['slug' => $board->slug]);
    $mobileTitle = ForumBoards::label($board);
    $readable = ! $readLocked && $canRead;
    $canFavorite = $profile && $thread->isPublished();
    $guestReply = $readable && ! $canReply && ! $profile && $thread->isPublished() && ! $thread->is_closed;
    $hasActionBar = ($readable && $canReply) || $guestReply;
@endphp

@section('content')
<x-m::page class="jf-m-forum-page jf-m-forum-thread">
    @include('front.mobile.forum.parts.crumb')
    @include('front.mobile.forum.parts.topic')

    @if ($product)
        <section class="jf-m-card">
            <p class="jf-m-kicker">{{ __('front.forum.linked_product') }}</p>
            @include('front.mobile.forum.partials.product', ['product' => $product])
        </section>
    @endif

    @if (! $readLocked && $thread->isPaid() && filled($thread->preview))
        <section class="jf-m-card">
            <p class="jf-m-kicker">{{ __('front.forum.preview') }}</p>
            <div class="jf-forum-content">{!! ForumContent::render($thread->preview) !!}</div>
        </section>
    @endif

    @if ($readLocked)
        @include('front.forum.content.read-locked')
    @elseif (! $canRead)
        @include('front.mobile.forum.parts.paywall')
    @else
        @includeIf('front.forum.play.thread-panel')
        @if ($poll->isNotEmpty())
            @include('front.forum.partials.poll')
        @endif

        @foreach ($posts as $post)
            @include('front.mobile.forum.partials.post', ['post' => $post])
        @endforeach
        {{ $posts->links('front.mobile.pagination') }}

        @if ($canReply)
            @include('front.mobile.forum.parts.reply')
        @elseif ($thread->is_closed)
            <x-m::empty :message="__('front.forum.error_closed')" />
        @endif
    @endif
</x-m::page>
@endsection

@if ($hasActionBar)
    @section('mobile_actions')
        @if ($guestReply)
            <x-m::button variant="primary" :href="route('front.shop.login')">{{ __('front.forum.login_to_reply') }}</x-m::button>
        @else
            <a class="jf-m-forum-replybar" href="#reply" data-jf-m-forum-reply><x-m::icon name="edit" size="18" /><span>{{ __('front_mobile_forum.write_reply') }}</span></a>
            @if ($canFavorite)
                @include('front.mobile.forum.parts.favorite')
            @endif
        @endif
    @endsection
@endif
