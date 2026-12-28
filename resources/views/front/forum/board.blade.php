@extends('front.layouts.app')

@php
    use App\Support\Forum\ForumBoards;
    use App\Support\Forum\ForumFeed;
    use App\Support\Forum\ForumProfiles;
@endphp

@section('content')
<div class="jf-container jf-forum-page">
    @include('front.forum.partials.flash')
    @include('front.forum.partials.crumb')
    <div class="jf-forum-pagehead">
        <div>
            <h1>{{ $title }}</h1>
            <p class="jf-forum-meta">
                {{ $board->t('description', '') }}
                @unless ($board->isCategory())
                    · {{ __('front.forum.threads') }} {{ $board->thread_count }} · {{ __('front.forum.posts') }} {{ $board->post_count }}
                @endunless
            </p>
            @if ($moderators->isNotEmpty())
                <p class="jf-forum-meta">
                    {{ __('front.forum.moderators') }}:
                    @foreach ($moderators as $mod)
                        <a href="{{ route('front.forum.user', ['id' => $mod->customer_id]) }}">{{ ForumProfiles::displayName($mod->customer) }}</a>
                    @endforeach
                </p>
            @endif
        </div>
        @if ($canPost)
            <a class="jf-forum-btn" href="{{ route('front.forum.create', ['board' => $board->slug]) }}">{{ __('front.forum.new_thread') }}</a>
        @elseif (! $profile && ! $board->isCategory())
            <a class="jf-forum-btn" href="{{ route('front.shop.login') }}">{{ __('front.forum.login_to_post') }}</a>
        @endif
    </div>

    @if ($children->isNotEmpty())
        <section class="jf-forum-panel">
            <div class="jf-forum-boards">
                @foreach ($children as $child)
                    <article class="jf-forum-board">
                        <div class="jf-forum-board__body">
                            <h3><a href="{{ route('front.forum.board', ['slug' => $child->slug]) }}">{{ ForumBoards::label($child) }}</a></h3>
                            <p class="jf-forum-board__desc">{{ $child->t('description', '') }}</p>
                            <p class="jf-forum-meta">{{ __('front.forum.threads') }} {{ $child->thread_count }} · {{ __('front.forum.posts') }} {{ $child->post_count }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="jf-forum-panel">
        <div class="jf-forum-filters">
            <nav class="jf-forum-tabs" aria-label="{{ __('front.shop.sort') }}">
                @foreach (ForumFeed::SORTS as $option)
                    <a class="{{ $sort === $option ? 'is-active' : '' }}" href="{{ $boardUrl(['sort' => $option, 'type' => $typeId]) }}">{{ __('front.forum.sort_'.$option) }}</a>
                @endforeach
            </nav>
            @if ($types->isNotEmpty())
                <nav class="jf-forum-chips" aria-label="{{ __('front.forum.thread_type') }}">
                    <a class="{{ $typeId === 0 ? 'is-active' : '' }}" href="{{ $boardUrl(['sort' => $sort]) }}">{{ __('front.forum.all') }}</a>
                    @foreach ($types as $type)
                        <a class="{{ $typeId === (int) $type->id ? 'is-active' : '' }}" href="{{ $boardUrl(['sort' => $sort, 'type' => $type->id]) }}">{{ $type->t('name', $type->name) }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
        @if ($bulkForm)
            @includeIf('front.forum.play.board-bulk')
        @endif
        @include('front.forum.partials.threads', ['threads' => $threads, 'showBoard' => $children->isNotEmpty(), 'bulkForm' => $bulkForm])
    </section>
    <div class="jf-forum-pager">{{ $threads->links() }}</div>
</div>
@endsection
