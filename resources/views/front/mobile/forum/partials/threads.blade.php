@php
    use App\Support\Forum\ForumBoards;
    use App\Support\Forum\ForumLayout;
    use App\Support\Forum\ForumProfiles;
    $showBoard = $showBoard ?? true;
@endphp
<ul class="jf-m-threads">
    @forelse ($threads as $row)
        @php
            $authorName = ForumProfiles::displayName($row->author);
            $rowBoard = ForumBoards::find((int) $row->board_id);
        @endphp
        <li class="jf-m-thread">
            @if (! empty($bulkForm))
                <input class="jf-m-thread__check" type="checkbox" name="ids[]" value="{{ $row->id }}" form="{{ $bulkForm }}" aria-label="{{ $row->title }}">
            @endif
            <div class="jf-m-thread__main">
                <div class="jf-m-thread__tags">
                    @if ($row->isPinned())<span class="jf-forum-tag jf-forum-tag--sticky">{{ __('front.forum.sticky') }}</span>@endif
                    @if ($row->bounty > 0)<span class="jf-forum-tag jf-forum-tag--bounty">{{ __('front.forum.bounty_tag', ['n' => $row->bounty]) }}</span>@endif
                    @if ($row->has_attachment)<span class="jf-forum-tag">{{ __('front.forum.attachment_tag') }}</span>@endif
                    @if ($row->read_exp > 0)<span class="jf-forum-tag">{{ __('front.forum.read_exp_tag', ['n' => $row->read_exp]) }}</span>@endif
                    @if ($row->is_digest)<span class="jf-forum-tag jf-forum-tag--digest">{{ __('front.forum.digest') }}</span>@endif
                    @if ($row->isPaid())<span class="jf-forum-tag jf-forum-tag--paid">@money($row->price)</span>@endif
                    @if ($row->is_closed)<span class="jf-forum-tag">{{ __('front.forum.closed') }}</span>@endif
                    @unless ($row->isPublished())<span class="jf-forum-tag jf-forum-tag--warn">{{ __('front.forum.status_'.$row->status) }}</span>@endunless
                    @if ($row->type)<span class="jf-forum-tag jf-forum-tag--type">{{ $row->type->t('name', $row->type->name) }}</span>@endif
                </div>
                <a class="jf-m-thread__title{{ $row->isHighlighted() ? ' jf-forum-hl jf-forum-hl--'.($row->highlight_color ?: 'red') : '' }}" href="{{ route('front.forum.thread', ['id' => $row->id]) }}">{{ $row->title }}</a>
                @if (! empty($withExcerpt) && filled($row->excerpt) && (int) $row->read_exp <= 0)
                    <p class="jf-m-thread__excerpt">{{ $row->excerpt }}</p>
                @endif
                <p class="jf-m-thread__meta">
                    <a href="{{ route('front.forum.user', ['id' => $row->customer_id]) }}"><span class="jf-m-avatar jf-m-avatar--xs" aria-hidden="true">{{ ForumLayout::initial($authorName) }}</span>{{ $authorName }}</a>
                    @if ($showBoard && $rowBoard)
                        <a href="{{ route('front.forum.board', ['slug' => $rowBoard->slug]) }}">{{ ForumBoards::label($rowBoard) }}</a>
                    @endif
                    <span>{{ $row->last_posted_at?->diffForHumans() }}</span>
                </p>
                <p class="jf-m-thread__stats">
                    <span><x-m::icon name="chat" size="14" />{{ $row->reply_count }} {{ __('front.forum.replies') }}</span>
                    <span><x-m::icon name="eye" size="14" />{{ $row->view_count }} {{ __('front.forum.views') }}</span>
                </p>
            </div>
        </li>
    @empty
        <li class="jf-m-empty">{{ $empty ?? __('front.forum.no_threads') }}</li>
    @endforelse
</ul>
