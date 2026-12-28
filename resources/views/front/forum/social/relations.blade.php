@extends('front.forum.my.layout')

@php
    use App\Enums\Forum\ForumRelationTab;
    use App\Support\Forum\ForumLayout;
@endphp

@section('account')
<nav class="jf-forum-tabs">
    @foreach (ForumRelationTab::cases() as $item)
        <a class="{{ $tab === $item ? 'is-active' : '' }}" href="{{ route('front.forum.my.relations', ['tab' => $item->value]) }}">{{ __('forum_social.tab_'.$item->value) }}</a>
    @endforeach
</nav>
@if ($tab === ForumRelationTab::Feed)
    @include('front.forum.partials.threads', ['threads' => $threads, 'empty' => __('forum_social.empty_feed')])
    <div class="jf-forum-pager">{{ $threads->links() }}</div>
@else
    <ul class="jf-forum-list jf-forum-social-list">
        @forelse ($rows as $row)
            @php
                $peer = $row->peer;
                $peerId = (int) $peer?->customer_id;
            @endphp
            @continue(! $peer)
            <li>
                <span class="jf-forum-avatar" aria-hidden="true">{{ ForumLayout::initial($peer->username) }}</span>
                <div class="jf-forum-social-main">
                    @if ($peer->isBanned())
                        <span class="jf-forum-strong">{{ $peer->username }}</span>
                    @else
                        <a class="jf-forum-strong" href="{{ route('front.forum.user', ['id' => $peerId]) }}">{{ $peer->username }}</a>
                    @endif
                    @if ($peer->group)<span class="jf-forum-tag">{{ $peer->group->t('name', $peer->group->name) }}</span>@endif
                    @if (filled($peer->signature))<p class="jf-forum-meta">{{ $peer->signature }}</p>@endif
                </div>
                <div class="jf-forum-inline jf-forum-social-side">
                    @if ($tab === ForumRelationTab::Blocked)
                        @include('front.forum.social.action-form', ['action' => 'unblock', 'target' => $peerId])
                    @else
                        @if (in_array($peerId, $followed, true))
                            @include('front.forum.social.action-form', ['action' => 'unfollow', 'target' => $peerId])
                        @elseif (! $peer->isBanned())
                            @include('front.forum.social.action-form', ['action' => 'follow', 'target' => $peerId])
                        @endif
                        @if (! $peer->isBanned() && \App\Support\Forum\Social\ForumMessagePolicy::enabled())
                            <a class="jf-forum-btn jf-forum-btn--sm jf-forum-btn--ghost" href="{{ route('front.forum.my.messages.show', ['id' => $peerId]) }}">{{ __('forum_social.message') }}</a>
                        @endif
                    @endif
                </div>
            </li>
        @empty
            <li class="jf-forum-empty">{{ __('forum_social.empty_relations') }}</li>
        @endforelse
    </ul>
    <div class="jf-forum-pager">{{ $rows->links() }}</div>
@endif
@endsection
