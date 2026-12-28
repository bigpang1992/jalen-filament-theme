@php
    use App\Support\Forum\ForumAccess;
    use App\Support\Forum\ForumBoards;
    use App\Support\Forum\ForumLayout;
@endphp
@forelse ($categories as $category)
    <section class="jf-m-section jf-m-forum-category">
        <h2 class="jf-m-forum-category__head">
            <a href="{{ route('front.forum.board', ['slug' => $category->slug]) }}">{{ ForumBoards::label($category) }}<x-m::icon name="next" size="16" /></a>
        </h2>
        <div class="jf-m-list">
            @foreach (ForumBoards::children((int) $category->id) as $item)
                @php
                    $open = ForumAccess::canViewBoard($profile, $item);
                    $itemName = ForumBoards::label($item);
                    $itemDesc = $item->t('description', '');
                    $subs = ForumBoards::children((int) $item->id);
                @endphp
                <article class="jf-m-forum-board{{ $open ? '' : ' is-locked' }}">
                    <span class="jf-m-forum-board__icon" aria-hidden="true">{{ ForumLayout::initial($itemName) }}</span>
                    <div class="jf-m-forum-board__body">
                        <h3>
                            <a href="{{ route('front.forum.board', ['slug' => $item->slug]) }}">{{ $itemName }}</a>
                            @unless ($open)<x-m::badge tone="muted">{{ __('front.forum.restricted') }}</x-m::badge>@endunless
                        </h3>
                        @if (filled($itemDesc))<p class="jf-m-forum-board__desc">{{ $itemDesc }}</p>@endif
                        <p class="jf-m-muted">{{ __('front.forum.threads') }} {{ $item->thread_count }} · {{ __('front.forum.posts') }} {{ $item->post_count }}</p>
                        @if ($item->lastThread)
                            <a class="jf-m-forum-board__last" href="{{ route('front.forum.thread', ['id' => $item->lastThread->id]) }}"><x-m::icon name="chat" size="14" /><span>{{ $item->lastThread->title }}</span></a>
                        @endif
                        @if ($subs->isNotEmpty())
                            <div class="jf-m-forum-board__subs">
                                @foreach ($subs as $sub)
                                    <a href="{{ route('front.forum.board', ['slug' => $sub->slug]) }}">{{ ForumBoards::label($sub) }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@empty
    <x-m::empty :message="__('front.forum.no_boards')" />
@endforelse
