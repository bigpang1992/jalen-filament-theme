@extends('front.mobile.layouts.app')

@php
    use App\Support\Forum\ForumContent;
    use App\Support\Forum\ForumProfiles;
    use Illuminate\Support\Facades\Lang;

    $title = __('front.forum.moderate');
    $mobileBack = route('front.forum.index');
@endphp

@section('content')
<x-m::page class="jf-m-forum-page" :title="__('front.forum.review_queue')">
    @include('front.mobile.forum.parts.mod-tabs', ['modTab' => 'review'])

    @if ($queue->isNotEmpty())
        <form class="jf-m-card jf-m-form jf-m-forum-reviewbar" id="jf-forum-review" method="post" action="{{ route('front.forum.moderate.review') }}" data-forum-confirm="{{ __('forum_play.confirm_bulk') }}">
            @csrf
            <strong>{{ __('forum_play.bulk_review') }}</strong>
            <input type="text" name="reason" maxlength="255" placeholder="{{ __('front.forum.reason') }}" aria-label="{{ __('front.forum.reason') }}">
            <div class="jf-m-forum-pair">
                <x-m::button variant="primary" name="action" value="approve">{{ __('front.forum.mod_approve') }}</x-m::button>
                <x-m::button variant="danger" name="action" value="reject">{{ __('front.forum.mod_reject') }}</x-m::button>
            </div>
        </form>
    @endif

    @forelse ($queue as $item)
        <article class="jf-m-card jf-m-forum-queue">
            <div class="jf-m-forum-queue__head">
                <label class="jf-m-forum-queue__check">
                    <input type="checkbox" name="ids[]" value="{{ $item->id }}" form="jf-forum-review" aria-label="{{ $item->thread->title }}">
                </label>
                <div class="jf-m-forum-queue__title">
                    <a href="{{ route('front.forum.thread', ['id' => $item->thread_id]) }}">{{ $item->thread->title }}</a>
                    <p class="jf-m-muted">{{ ForumProfiles::displayName($item->author) }} · #{{ $item->floor }} · {{ $item->created_at?->format('Y-m-d H:i') }}</p>
                </div>
            </div>
            <p class="jf-m-forum-queue__body">{{ ForumContent::plain($item->body, 200) }}</p>
            <form class="jf-m-forum-pair" method="post" action="{{ route('front.forum.moderate.post', ['id' => $item->id]) }}">
                @csrf
                <x-m::button variant="soft" name="action" value="approve">{{ __('front.forum.mod_approve') }}</x-m::button>
                <x-m::button name="action" value="reject">{{ __('front.forum.mod_reject') }}</x-m::button>
            </form>
        </article>
    @empty
        <x-m::empty :message="__('front.forum.queue_empty')" />
    @endforelse
    {{ $queue->links('front.mobile.pagination') }}

    <x-m::section :title="__('front.forum.mod_logs')">
        @if ($logs->isEmpty())
            <x-m::empty :message="__('front.forum.empty')" />
        @else
            <ul class="jf-m-list jf-m-forum-logs">
                @foreach ($logs as $log)
                    <li>
                        <span>{{ $log->customer ? ForumProfiles::displayName($log->customer) : __('front.forum.admin') }} · {{ Lang::has('forum_play.mod_'.$log->action) ? __('forum_play.mod_'.$log->action) : __('front.forum.mod_'.$log->action) }} · {{ $log->thread?->title }} @if ($log->reason)({{ $log->reason }})@endif</span>
                        <span class="jf-m-muted">{{ $log->created_at?->format('Y-m-d H:i') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-m::section>
</x-m::page>
@endsection
