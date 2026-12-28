@php
    use App\Support\Forum\ForumBoards;
    use App\Support\Forum\ForumLayout;
    use App\Support\Forum\ForumProfiles;
    $showBoard = $showBoard ?? true;
@endphp
<ul class="jf-forum-threads">
    @forelse ($threads as $row)
        @php
            $authorName = ForumProfiles::displayName($row->author);
            $rowBoard = ForumBoards::find((int) $row->board_id);
        @endphp
        <li class="jf-forum-thread">
            @if (! empty($bulkForm))
                <input class="jf-forum-bulk-check" type="checkbox" name="ids[]" value="{{ $row->id }}" form="{{ $bulkForm }}" aria-label="{{ $row->title }}">
            @endif
            <a class="jf-forum-avatar" href="{{ route('front.forum.user', ['id' => $row->customer_id]) }}" aria-hidden="true" tabindex="-1">{{ ForumLayout::initial($authorName) }}</a>
            <div class="jf-forum-thread__main">
                <div class="jf-forum-thread__title">
                    @if ($row->isPinned())<span class="jf-forum-tag jf-forum-tag--sticky">{{ __('front.forum.sticky') }}</span>@endif
                    @if ($row->bounty > 0)<span class="jf-forum-tag jf-forum-tag--bounty">{{ __('front.forum.bounty_tag', ['n' => $row->bounty]) }}</span>@endif
                    @if ($row->has_attachment)<span class="jf-forum-tag">{{ __('front.forum.attachment_tag') }}</span>@endif
                    @if ($row->read_exp > 0)<span class="jf-forum-tag">{{ __('front.forum.read_exp_tag', ['n' => $row->read_exp]) }}</span>@endif
                    @if ($row->is_digest)<span class="jf-forum-tag jf-forum-tag--digest">{{ __('front.forum.digest') }}</span>@endif
                    @if ($row->isPaid())<span class="jf-forum-tag jf-forum-tag--paid">@money($row->price)</span>@endif
                    @if ($row->is_closed)<span class="jf-forum-tag">{{ __('front.forum.closed') }}</span>@endif
                    @unless ($row->isPublished())<span class="jf-forum-tag jf-forum-tag--warn">{{ __('front.forum.status_'.$row->status) }}</span>@endunless
                    @if ($row->type)<span class="jf-forum-tag jf-forum-tag--type">{{ $row->type->t('name', $row->type->name) }}</span>@endif
                    <a @if ($row->isHighlighted()) class="jf-forum-hl jf-forum-hl--{{ $row->highlight_color ?: 'red' }}" @endif href="{{ route('front.forum.thread', ['id' => $row->id]) }}">{{ $row->title }}</a>
                </div>
                @if (! empty($withExcerpt) && filled($row->excerpt) && (int) $row->read_exp <= 0)
                    <p class="jf-forum-thread__excerpt">{{ $row->excerpt }}</p>
                @endif
                <p class="jf-forum-meta">
                    <a href="{{ route('front.forum.user', ['id' => $row->customer_id]) }}">{{ $authorName }}</a>
                    @if ($showBoard && $rowBoard)
                        · <a href="{{ route('front.forum.board', ['slug' => $rowBoard->slug]) }}">{{ ForumBoards::label($rowBoard) }}</a>
                    @endif
                    · {{ $row->last_posted_at?->diffForHumans() }}
                </p>
            </div>
            <div class="jf-forum-thread__stats">
                <span><b>{{ $row->reply_count }}</b> {{ __('front.forum.replies') }}</span>
                <span>{{ $row->view_count }} {{ __('front.forum.views') }}</span>
            </div>
        </li>
    @empty
        <li class="jf-forum-empty">{{ $empty ?? __('front.forum.no_threads') }}</li>
    @endforelse
</ul>
