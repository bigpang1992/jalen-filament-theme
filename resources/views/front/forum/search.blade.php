@extends('front.layouts.app')

@php
    $title = __('front.cms.search');
@endphp

@section('content')
<div class="jf-container jf-forum-page">
    <div class="jf-forum-pagehead">
        <h1>{{ __('front.cms.search') }}@if ($term !== ''): {{ $term }}@endif</h1>
    </div>
    @include('front.forum.partials.search-tabs', ['active' => 'threads'])
    <form class="jf-forum-panel jf-forum-form jf-forum-searchfilters" method="get" action="{{ route('front.cms.search') }}">
        <label class="jf-forum-field">
            <span>{{ __('forum_play.keyword') }}</span>
            <input type="text" name="q" maxlength="60" value="{{ $term }}">
        </label>
        <label class="jf-forum-field">
            <span>{{ __('front.forum.board') }}</span>
            <select name="board">
                <option value="">{{ __('front.forum.all') }}</option>
                @foreach ($boards as $boardId => $boardName)
                    <option value="{{ $boardId }}" @selected($filters->boardId === $boardId)>{{ $boardName }}</option>
                @endforeach
            </select>
        </label>
        <label class="jf-forum-field">
            <span>{{ __('forum_play.author') }}</span>
            <input type="text" name="author" maxlength="20" value="{{ $filters->author }}">
        </label>
        <label class="jf-forum-field">
            <span>{{ __('forum_play.range') }}</span>
            <select name="range">
                @foreach (\App\Enums\Forum\ForumSearchRange::cases() as $range)
                    <option value="{{ $range->value }}" @selected($filters->range === $range)>{{ $range->label() }}</option>
                @endforeach
            </select>
        </label>
        <label class="jf-forum-field">
            <span>{{ __('front.shop.sort') }}</span>
            <select name="sort">
                @foreach (\App\Support\Forum\Play\ForumSearchFilters::SORTS as $sort)
                    <option value="{{ $sort }}" @selected($filters->sort === $sort)>{{ __('front.forum.sort_'.$sort) }}</option>
                @endforeach
            </select>
        </label>
        <div class="jf-forum-searchfilters__foot">
            <label class="jf-forum-check"><input type="checkbox" name="digest" value="1" @checked($filters->digestOnly)> {{ __('forum_play.digest_only') }}</label>
            <label class="jf-forum-check"><input type="checkbox" name="title_only" value="1" @checked($filters->titleOnly)> {{ __('forum_play.title_only') }}</label>
            <button class="jf-forum-btn jf-forum-btn--sm" type="submit">{{ __('front.cms.search') }}</button>
            <a class="jf-forum-link" href="{{ route('front.cms.search') }}">{{ __('forum_play.reset') }}</a>
        </div>
    </form>
    <section class="jf-forum-panel">
        @if ($threads === null)
            <p class="jf-forum-empty">{{ __('front.forum.search_hint') }}</p>
        @else
            @include('front.forum.partials.threads', ['threads' => $threads, 'withExcerpt' => true, 'empty' => __('front.forum.search_empty')])
        @endif
    </section>
    @if ($threads)
        <div class="jf-forum-pager">{{ $threads->links() }}</div>
    @endif
</div>
@endsection
