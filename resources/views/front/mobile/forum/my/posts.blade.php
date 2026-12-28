@extends('front.mobile.layouts.account')

@section('account')
<nav class="jf-m-segment" aria-label="{{ __('front.forum.my_posts') }}">
    <a class="{{ $tab === 'threads' ? 'is-active' : '' }}" href="{{ route('front.forum.my.posts') }}" @if ($tab === 'threads') aria-current="page" @endif>{{ __('front.forum.threads') }}</a>
    <a class="{{ $tab === 'replies' ? 'is-active' : '' }}" href="{{ route('front.forum.my.posts', ['tab' => 'replies']) }}" @if ($tab === 'replies') aria-current="page" @endif>{{ __('front.forum.replies') }}</a>
</nav>
@if ($tab === 'threads')
    @include('front.mobile.forum.partials.threads', ['threads' => $items])
@elseif ($items->isEmpty())
    <x-m::empty :message="__('front.forum.empty')" />
@else
    <ul class="jf-m-list">
        @foreach ($items as $reply)
            <li class="jf-m-account-entry">
                <a class="jf-m-account-entry__title" href="{{ route('front.forum.thread', ['id' => $reply->thread_id]) }}#p{{ $reply->id }}">{{ $reply->thread->title }}</a>
                <p class="jf-m-account-entry__text">{{ \App\Support\Forum\ForumContent::plain($reply->body) }}</p>
                <p class="jf-m-account-entry__meta">
                    @unless ($reply->isPublished())<x-m::badge tone="warn">{{ __('front.forum.status_'.$reply->status) }}</x-m::badge>@endunless
                    <time dir="ltr">{{ $reply->created_at?->format('Y-m-d H:i') }}</time>
                </p>
            </li>
        @endforeach
    </ul>
@endif
{{ $items->links('front.mobile.pagination') }}
@endsection
