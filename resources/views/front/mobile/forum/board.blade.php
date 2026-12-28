@extends('front.mobile.layouts.app')

@php
    use App\Support\Forum\ForumBoards;
    use App\Support\Forum\ForumFeed;
    use App\Support\Forum\ForumLayout;
    use App\Support\Forum\ForumProfiles;

    $parentBoard = count($chain) > 1 ? $chain[count($chain) - 2] : null;
    $mobileBack = $parentBoard ? route('front.forum.board', ['slug' => $parentBoard->slug]) : route('front.forum.index');
    $boardDesc = $board->t('description', '');
@endphp

@section('content')
<x-m::page class="jf-m-forum-page" :title="$title" :lead="filled($boardDesc) ? $boardDesc : null">
    @include('front.mobile.forum.parts.crumb')

    @if (! $board->isCategory() || $moderators->isNotEmpty() || $canPost)
    <section class="jf-m-card jf-m-forum-boardinfo">
        @unless ($board->isCategory())
            <dl class="jf-m-forum-stats jf-m-forum-stats--2">
                <div><dt>{{ __('front.forum.threads') }}</dt><dd>{{ $board->thread_count }}</dd></div>
                <div><dt>{{ __('front.forum.posts') }}</dt><dd>{{ $board->post_count }}</dd></div>
            </dl>
        @endunless
        @if ($moderators->isNotEmpty())
            <div class="jf-m-forum-mods">
                <span class="jf-m-muted">{{ __('front.forum.moderators') }}:</span>
                @foreach ($moderators as $mod)
                    <a href="{{ route('front.forum.user', ['id' => $mod->customer_id]) }}">{{ ForumProfiles::displayName($mod->customer) }}</a>
                @endforeach
            </div>
        @endif
        @if ($canPost)
            <x-m::button variant="primary" block :href="route('front.forum.create', ['board' => $board->slug])"><x-m::icon name="plus" size="18" />{{ __('front.forum.new_thread') }}</x-m::button>
        @elseif (! $profile && ! $board->isCategory())
            <x-m::button variant="primary" block :href="route('front.shop.login')">{{ __('front.forum.login_to_post') }}</x-m::button>
        @endif
    </section>
    @endif

    @if ($children->isNotEmpty())
        <div class="jf-m-list">
            @foreach ($children as $child)
                @php
                    $childName = ForumBoards::label($child);
                    $childDesc = $child->t('description', '');
                @endphp
                <article class="jf-m-forum-board">
                    <span class="jf-m-forum-board__icon" aria-hidden="true">{{ ForumLayout::initial($childName) }}</span>
                    <div class="jf-m-forum-board__body">
                        <h3><a href="{{ route('front.forum.board', ['slug' => $child->slug]) }}">{{ $childName }}</a></h3>
                        @if (filled($childDesc))<p class="jf-m-forum-board__desc">{{ $childDesc }}</p>@endif
                        <p class="jf-m-muted">{{ __('front.forum.threads') }} {{ $child->thread_count }} · {{ __('front.forum.posts') }} {{ $child->post_count }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <div class="jf-m-forum-filters">
        <x-m::chips :label="__('front.shop.sort')">
            @foreach (ForumFeed::SORTS as $option)
                <a class="{{ $sort === $option ? 'is-active' : '' }}" href="{{ $boardUrl(['sort' => $option, 'type' => $typeId]) }}" @if ($sort === $option) aria-current="true" @endif>{{ __('front.forum.sort_'.$option) }}</a>
            @endforeach
        </x-m::chips>
        @if ($types->isNotEmpty())
            <x-m::chips :label="__('front.forum.thread_type')">
                <a class="{{ $typeId === 0 ? 'is-active' : '' }}" href="{{ $boardUrl(['sort' => $sort]) }}">{{ __('front.forum.all') }}</a>
                @foreach ($types as $type)
                    <a class="{{ $typeId === (int) $type->id ? 'is-active' : '' }}" href="{{ $boardUrl(['sort' => $sort, 'type' => $type->id]) }}">{{ $type->t('name', $type->name) }}</a>
                @endforeach
            </x-m::chips>
        @endif
    </div>

    @if ($bulkForm)
        <details class="jf-m-fold jf-m-forum-bulk">
            <summary>{{ __('forum_play.bulk_moderate') }}</summary>
            <div class="jf-m-fold__body">@includeIf('front.forum.play.board-bulk')</div>
        </details>
    @endif

    @include('front.mobile.forum.partials.threads', ['threads' => $threads, 'showBoard' => $children->isNotEmpty(), 'bulkForm' => $bulkForm])
    {{ $threads->links('front.mobile.pagination') }}
</x-m::page>
@endsection
