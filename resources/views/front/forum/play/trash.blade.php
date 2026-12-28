@extends('front.layouts.app')

@php
    use App\Support\Forum\ForumBoards;
    use App\Support\Forum\ForumContent;
    use App\Support\Forum\ForumProfiles;
    use App\Support\Forum\Play\ForumTrash;
    $title = __('forum_play.trash');
@endphp

@section('content')
<div class="jf-container jf-forum-page">
    @include('front.forum.partials.flash')
    <div class="jf-forum-pagehead">
        <h1>{{ $title }}</h1>
        <a class="jf-forum-btn jf-forum-btn--ghost" href="{{ route('front.forum.moderate') }}">{{ __('front.forum.review_queue') }}</a>
    </div>
    <section class="jf-forum-panel">
        <div class="jf-forum-filters">
            <nav class="jf-forum-tabs" aria-label="{{ $title }}">
                @foreach ([ForumTrash::THREADS, ForumTrash::REPLIES] as $option)
                    <a class="{{ $tab === $option ? 'is-active' : '' }}" href="{{ route('front.forum.moderate.trash', ['tab' => $option]) }}">{{ __('forum_play.trash_'.$option) }}</a>
                @endforeach
            </nav>
        </div>
        <ul class="jf-forum-list">
            @forelse ($items as $item)
                @php $trashBoard = ForumBoards::find((int) $item->thread->board_id); @endphp
                <li>
                    <div>
                        <span class="jf-forum-strong">{{ $item->thread->title }}</span>
                        <p class="jf-forum-meta">
                            {{ ForumProfiles::displayName($item->author) }}
                            @if ($trashBoard) · {{ ForumBoards::label($trashBoard) }}@endif
                            · #{{ $item->floor }} · {{ $item->updated_at?->format('Y-m-d H:i') }}
                        </p>
                        <p>{{ ForumContent::plain($item->body, 200) }}</p>
                    </div>
                    <div class="jf-forum-trash-actions">
                        <form method="post" action="{{ route('front.forum.moderate.trash.act', ['id' => $item->id]) }}">
                            @csrf
                            <button class="jf-forum-btn jf-forum-btn--sm" name="action" value="{{ ForumTrash::RESTORE }}">{{ __('forum_play.mod_restore') }}</button>
                        </form>
                        <details class="jf-forum-purge">
                            <summary class="jf-forum-link jf-forum-link--danger">{{ __('forum_play.mod_purge') }}</summary>
                            <form method="post" action="{{ route('front.forum.moderate.trash.act', ['id' => $item->id]) }}" data-forum-confirm="{{ __('forum_play.confirm_purge') }}">
                                @csrf
                                <label class="jf-forum-check"><input type="checkbox" name="confirm" value="1" required> {{ __('forum_play.confirm_purge') }}</label>
                                <button class="jf-forum-btn jf-forum-btn--sm jf-forum-btn--ghost" name="action" value="{{ ForumTrash::PURGE }}">{{ __('forum_play.mod_purge') }}</button>
                            </form>
                        </details>
                    </div>
                </li>
            @empty
                <li class="jf-forum-empty">{{ __('forum_play.trash_empty') }}</li>
            @endforelse
        </ul>
    </section>
    <div class="jf-forum-pager">{{ $items->links() }}</div>
</div>
@endsection
