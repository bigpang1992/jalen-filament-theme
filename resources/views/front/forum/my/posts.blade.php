@extends('front.forum.my.layout')

@section('account')
<nav class="jf-forum-tabs">
    <a class="{{ $tab === 'threads' ? 'is-active' : '' }}" href="{{ route('front.forum.my.posts') }}">{{ __('front.forum.threads') }}</a>
    <a class="{{ $tab === 'replies' ? 'is-active' : '' }}" href="{{ route('front.forum.my.posts', ['tab' => 'replies']) }}">{{ __('front.forum.replies') }}</a>
</nav>
@if ($tab === 'threads')
    @include('front.forum.partials.threads', ['threads' => $items])
@else
    <ul class="jf-forum-list">
        @forelse ($items as $reply)
            <li>
                <div>
                    <a class="jf-forum-strong" href="{{ route('front.forum.thread', ['id' => $reply->thread_id]) }}#p{{ $reply->id }}">{{ $reply->thread->title }}</a>
                    <p>{{ \App\Support\Forum\ForumContent::plain($reply->body) }}</p>
                </div>
                <span class="jf-forum-meta">
                    @unless ($reply->isPublished())<span class="jf-forum-tag jf-forum-tag--warn">{{ __('front.forum.status_'.$reply->status) }}</span>@endunless
                    {{ $reply->created_at?->format('Y-m-d H:i') }}
                </span>
            </li>
        @empty
            <li class="jf-forum-empty">{{ __('front.forum.empty') }}</li>
        @endforelse
    </ul>
@endif
<div class="jf-forum-pager">{{ $items->links() }}</div>
@endsection
