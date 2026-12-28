@extends('front.mobile.layouts.account')

@php
    use App\Support\Forum\ForumBoards;
    use App\Support\Forum\ForumContent;
@endphp

@section('account')
<p class="jf-m-account-rule">{{ __('forum_content.draft_usage', ['used' => $drafts->total(), 'limit' => $limit]) }}</p>
@forelse ($drafts as $item)
    @php
        $draftBoard = $item->board_id ? ForumBoards::find((int) $item->board_id) : null;
        $draftUrl = route('front.forum.create', ['draft' => $item->id]);
    @endphp
    <x-m::card class="jf-m-account-draft">
        <a class="jf-m-account-entry__title" href="{{ $draftUrl }}">{{ filled($item->title) ? $item->title : __('forum_content.untitled') }}</a>
        <p class="jf-m-account-entry__text">{{ ForumContent::plain($item->body) }}</p>
        <p class="jf-m-account-entry__meta">
            @if ($draftBoard)<span>{{ ForumBoards::label($draftBoard) }} ·</span>@endif
            <time dir="ltr">{{ $item->updated_at?->format('Y-m-d H:i') }}</time>
        </p>
        <div class="jf-m-account-cardfoot">
            <x-m::button variant="soft" size="sm" :href="$draftUrl"><x-m::icon name="edit" size="16" />{{ __('forum_content.continue_draft') }}</x-m::button>
            <form method="post" action="{{ route('front.forum.drafts.delete', ['id' => $item->id]) }}" data-forum-confirm="{{ __('forum_content.confirm_delete_draft') }}">
                @csrf
                <x-m::button variant="ghost" size="sm" class="jf-m-account-danger">{{ __('front.forum.delete') }}</x-m::button>
            </form>
        </div>
    </x-m::card>
@empty
    <x-m::empty :message="__('forum_content.no_drafts')" />
@endforelse
{{ $drafts->links('front.mobile.pagination') }}
@endsection
