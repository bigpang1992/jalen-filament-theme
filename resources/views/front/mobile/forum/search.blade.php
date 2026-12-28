@extends('front.mobile.layouts.app')

@php
    use App\Enums\Forum\ForumSearchRange;
    use App\Support\Forum\Play\ForumSearchFilters;

    $title = __('front.cms.search');
    $mobileBack = route('front.forum.index');
    $filterCount = count(array_diff_key($filters->toQuery($term), ['q' => true]));
@endphp

@section('content')
<x-m::page class="jf-m-forum-page" :title="$term !== '' ? $title.': '.$term : $title">
    @include('front.mobile.forum.partials.search-tabs', ['active' => 'threads'])

    <form class="jf-m-forum-search" method="get" action="{{ route('front.cms.search') }}" role="search">
        <div class="jf-m-searchbar jf-m-forum-searchbar">
            <input type="search" name="q" maxlength="60" value="{{ $term }}" enterkeyhint="search" placeholder="{{ __('forum_play.keyword') }}" aria-label="{{ __('forum_play.keyword') }}">
            <button type="submit" aria-label="{{ __('front.cms.search') }}"><x-m::icon name="search" /></button>
        </div>
        <div class="jf-m-between">
            <x-m::sheet :label="$filterCount > 0 ? __('front_mobile_forum.filters').' ('.$filterCount.')' : __('front_mobile_forum.filters')">
                <div class="jf-m-form">
                    <x-m::field :label="__('front.forum.board')">
                        <select name="board">
                            <option value="">{{ __('front.forum.all') }}</option>
                            @foreach ($boards as $boardId => $boardName)
                                <option value="{{ $boardId }}" @selected($filters->boardId === $boardId)>{{ $boardName }}</option>
                            @endforeach
                        </select>
                    </x-m::field>
                    <x-m::field :label="__('forum_play.author')">
                        <input type="text" name="author" maxlength="20" value="{{ $filters->author }}">
                    </x-m::field>
                    <x-m::field :label="__('forum_play.range')">
                        <select name="range">
                            @foreach (ForumSearchRange::cases() as $range)
                                <option value="{{ $range->value }}" @selected($filters->range === $range)>{{ $range->label() }}</option>
                            @endforeach
                        </select>
                    </x-m::field>
                    <x-m::field :label="__('front.shop.sort')">
                        <select name="sort">
                            @foreach (ForumSearchFilters::SORTS as $sort)
                                <option value="{{ $sort }}" @selected($filters->sort === $sort)>{{ __('front.forum.sort_'.$sort) }}</option>
                            @endforeach
                        </select>
                    </x-m::field>
                    <label class="jf-m-check"><input type="checkbox" name="digest" value="1" @checked($filters->digestOnly)> {{ __('forum_play.digest_only') }}</label>
                    <label class="jf-m-check"><input type="checkbox" name="title_only" value="1" @checked($filters->titleOnly)> {{ __('forum_play.title_only') }}</label>
                    <x-m::button variant="primary" block>{{ __('front.cms.search') }}</x-m::button>
                </div>
            </x-m::sheet>
            <a class="jf-m-forum-textlink" href="{{ route('front.cms.search') }}">{{ __('forum_play.reset') }}</a>
        </div>
    </form>

    @if ($threads === null)
        <x-m::empty :message="__('front.forum.search_hint')" />
    @else
        @include('front.mobile.forum.partials.threads', ['threads' => $threads, 'withExcerpt' => true, 'empty' => __('front.forum.search_empty')])
    @endif
    @if ($threads)
        {{ $threads->links('front.mobile.pagination') }}
    @endif
</x-m::page>
@endsection
