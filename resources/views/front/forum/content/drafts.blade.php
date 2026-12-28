@extends('front.forum.my.layout')

@php
    use App\Support\Forum\ForumBoards;
    use App\Support\Forum\ForumContent;
@endphp

@section('account')
<p class="jf-forum-meta jf-forum-drafts__count">{{ __('forum_content.draft_usage', ['used' => $drafts->total(), 'limit' => $limit]) }}</p>
<ul class="jf-forum-list jf-forum-drafts">
    @forelse ($drafts as $item)
        @php $draftBoard = $item->board_id ? ForumBoards::find((int) $item->board_id) : null; @endphp
        <li>
            <div>
                <a class="jf-forum-strong" href="{{ route('front.forum.create', ['draft' => $item->id]) }}">{{ filled($item->title) ? $item->title : __('forum_content.untitled') }}</a>
                <p>{{ ForumContent::plain($item->body) }}</p>
                <span class="jf-forum-meta">
                    @if ($draftBoard){{ ForumBoards::label($draftBoard) }} · @endif{{ $item->updated_at?->format('Y-m-d H:i') }}
                </span>
            </div>
            <div class="jf-forum-inline">
                <a class="jf-forum-btn jf-forum-btn--sm" href="{{ route('front.forum.create', ['draft' => $item->id]) }}">{{ __('forum_content.continue_draft') }}</a>
                <form method="post" action="{{ route('front.forum.drafts.delete', ['id' => $item->id]) }}" data-forum-confirm="{{ __('forum_content.confirm_delete_draft') }}">
                    @csrf
                    <button class="jf-forum-link jf-forum-link--danger" type="submit">{{ __('front.forum.delete') }}</button>
                </form>
            </div>
        </li>
    @empty
        <li class="jf-forum-empty">{{ __('forum_content.no_drafts') }}</li>
    @endforelse
</ul>
<div class="jf-forum-pager">{{ $drafts->links() }}</div>
@endsection
