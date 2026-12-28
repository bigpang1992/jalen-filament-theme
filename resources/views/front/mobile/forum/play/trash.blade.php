@extends('front.mobile.layouts.app')

@php
    use App\Support\Forum\ForumBoards;
    use App\Support\Forum\ForumContent;
    use App\Support\Forum\ForumProfiles;
    use App\Support\Forum\Play\ForumTrash;

    $title = __('forum_play.trash');
    $mobileBack = route('front.forum.moderate');
@endphp

@section('content')
<x-m::page class="jf-m-forum-page" :title="$title">
    @include('front.mobile.forum.parts.mod-tabs', ['modTab' => 'trash'])

    <x-m::chips :label="$title">
        @foreach ([ForumTrash::THREADS, ForumTrash::REPLIES] as $option)
            <a class="{{ $tab === $option ? 'is-active' : '' }}" href="{{ route('front.forum.moderate.trash', ['tab' => $option]) }}" @if ($tab === $option) aria-current="page" @endif>{{ __('forum_play.trash_'.$option) }}</a>
        @endforeach
    </x-m::chips>

    @forelse ($items as $item)
        @php $trashBoard = ForumBoards::find((int) $item->thread->board_id); @endphp
        <article class="jf-m-card jf-m-forum-queue">
            <div class="jf-m-forum-queue__title">
                <strong>{{ $item->thread->title }}</strong>
                <p class="jf-m-muted">
                    {{ ForumProfiles::displayName($item->author) }}
                    @if ($trashBoard) · {{ ForumBoards::label($trashBoard) }}@endif
                    · #{{ $item->floor }} · {{ $item->updated_at?->format('Y-m-d H:i') }}
                </p>
            </div>
            <p class="jf-m-forum-queue__body">{{ ForumContent::plain($item->body, 200) }}</p>
            <form method="post" action="{{ route('front.forum.moderate.trash.act', ['id' => $item->id]) }}">
                @csrf
                <x-m::button variant="soft" block name="action" value="{{ ForumTrash::RESTORE }}">{{ __('forum_play.mod_restore') }}</x-m::button>
            </form>
            <details class="jf-m-forum-purge">
                <summary>{{ __('forum_play.mod_purge') }}</summary>
                <form class="jf-m-form" method="post" action="{{ route('front.forum.moderate.trash.act', ['id' => $item->id]) }}" data-forum-confirm="{{ __('forum_play.confirm_purge') }}">
                    @csrf
                    <label class="jf-m-check"><input type="checkbox" name="confirm" value="1" required> {{ __('forum_play.confirm_purge') }}</label>
                    <x-m::button variant="danger" block name="action" value="{{ ForumTrash::PURGE }}">{{ __('forum_play.mod_purge') }}</x-m::button>
                </form>
            </details>
        </article>
    @empty
        <x-m::empty :message="__('forum_play.trash_empty')" />
    @endforelse
    {{ $items->links('front.mobile.pagination') }}
</x-m::page>
@endsection
