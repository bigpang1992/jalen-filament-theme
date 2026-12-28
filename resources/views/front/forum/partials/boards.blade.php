@php
    use App\Support\Forum\ForumAccess;
    use App\Support\Forum\ForumBoards;
@endphp
@forelse ($categories as $category)
    <section class="jf-forum-panel jf-forum-category">
        <header class="jf-forum-panel__head">
            <h2><a href="{{ route('front.forum.board', ['slug' => $category->slug]) }}">{{ ForumBoards::label($category) }}</a></h2>
        </header>
        <div class="jf-forum-boards">
            @foreach (ForumBoards::children((int) $category->id) as $item)
                @php $open = ForumAccess::canViewBoard($profile, $item); @endphp
                <article class="jf-forum-board {{ $open ? '' : 'is-locked' }}">
                    <span class="jf-forum-board__icon" aria-hidden="true">{{ \App\Support\Forum\ForumLayout::initial(ForumBoards::label($item)) }}</span>
                    <div class="jf-forum-board__body">
                        <h3>
                            <a href="{{ route('front.forum.board', ['slug' => $item->slug]) }}">{{ ForumBoards::label($item) }}</a>
                            @unless ($open)<span class="jf-forum-tag">{{ __('front.forum.restricted') }}</span>@endunless
                        </h3>
                        <p class="jf-forum-board__desc">{{ $item->t('description', '') }}</p>
                        <p class="jf-forum-meta">{{ __('front.forum.threads') }} {{ $item->thread_count }} · {{ __('front.forum.posts') }} {{ $item->post_count }}</p>
                        @if ($item->lastThread)
                            <a class="jf-forum-board__last" href="{{ route('front.forum.thread', ['id' => $item->lastThread->id]) }}">{{ $item->lastThread->title }}</a>
                        @endif
                        @php $subs = ForumBoards::children((int) $item->id); @endphp
                        @if ($subs->isNotEmpty())
                            <p class="jf-forum-board__subs">
                                @foreach ($subs as $sub)
                                    <a href="{{ route('front.forum.board', ['slug' => $sub->slug]) }}">{{ ForumBoards::label($sub) }}</a>
                                @endforeach
                            </p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@empty
    <section class="jf-forum-panel"><p class="jf-forum-empty">{{ __('front.forum.no_boards') }}</p></section>
@endforelse
