@extends('front.layouts.app')

@php
    use App\Support\Forum\ForumContent;
    use App\Support\Forum\ForumProfiles;
    $title = __('front.forum.moderate');
@endphp

@section('content')
<div class="jf-container jf-forum-page">
    @include('front.forum.partials.flash')
    <div class="jf-forum-pagehead">
        <h1>{{ __('front.forum.review_queue') }}</h1>
        <a class="jf-forum-btn jf-forum-btn--ghost" href="{{ route('front.forum.moderate.trash') }}">{{ __('forum_play.trash') }}</a>
    </div>
    <section class="jf-forum-panel">
        @if ($queue->isNotEmpty())
            <form class="jf-forum-form jf-forum-bulkbar" id="jf-forum-review" method="post" action="{{ route('front.forum.moderate.review') }}" data-forum-confirm="{{ __('forum_play.confirm_bulk') }}">
                @csrf
                <span class="jf-forum-strong">{{ __('forum_play.bulk_review') }}</span>
                <input type="text" name="reason" maxlength="255" placeholder="{{ __('front.forum.reason') }}" aria-label="{{ __('front.forum.reason') }}">
                <button class="jf-forum-btn jf-forum-btn--sm" name="action" value="approve">{{ __('front.forum.mod_approve') }}</button>
                <button class="jf-forum-btn jf-forum-btn--sm jf-forum-btn--ghost" name="action" value="reject">{{ __('front.forum.mod_reject') }}</button>
            </form>
        @endif
        <ul class="jf-forum-list">
            @forelse ($queue as $item)
                <li>
                    <div>
                        <input type="checkbox" name="ids[]" value="{{ $item->id }}" form="jf-forum-review" aria-label="{{ $item->thread->title }}">
                        <a class="jf-forum-strong" href="{{ route('front.forum.thread', ['id' => $item->thread_id]) }}">{{ $item->thread->title }}</a>
                        <p class="jf-forum-meta">{{ ForumProfiles::displayName($item->author) }} · #{{ $item->floor }} · {{ $item->created_at?->format('Y-m-d H:i') }}</p>
                        <p>{{ ForumContent::plain($item->body, 200) }}</p>
                    </div>
                    <form class="jf-forum-inline" method="post" action="{{ route('front.forum.moderate.post', ['id' => $item->id]) }}">
                        @csrf
                        <button class="jf-forum-btn jf-forum-btn--sm" name="action" value="approve">{{ __('front.forum.mod_approve') }}</button>
                        <button class="jf-forum-btn jf-forum-btn--sm jf-forum-btn--ghost" name="action" value="reject">{{ __('front.forum.mod_reject') }}</button>
                    </form>
                </li>
            @empty
                <li class="jf-forum-empty">{{ __('front.forum.queue_empty') }}</li>
            @endforelse
        </ul>
    </section>
    <div class="jf-forum-pager">{{ $queue->links() }}</div>
    <section class="jf-forum-panel">
        <header class="jf-forum-panel__head"><h2>{{ __('front.forum.mod_logs') }}</h2></header>
        <ul class="jf-forum-list">
            @forelse ($logs as $log)
                <li>
                    <span>{{ $log->customer ? ForumProfiles::displayName($log->customer) : __('front.forum.admin') }} · {{ \Illuminate\Support\Facades\Lang::has('forum_play.mod_'.$log->action) ? __('forum_play.mod_'.$log->action) : __('front.forum.mod_'.$log->action) }} · {{ $log->thread?->title }} @if ($log->reason)({{ $log->reason }})@endif</span>
                    <span class="jf-forum-meta">{{ $log->created_at?->format('Y-m-d H:i') }}</span>
                </li>
            @empty
                <li class="jf-forum-empty">{{ __('front.forum.empty') }}</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
