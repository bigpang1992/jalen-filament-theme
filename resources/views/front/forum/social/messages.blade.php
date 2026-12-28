@extends('front.forum.my.layout')

@section('account')
@unless ($canSend)
    <p class="jf-forum-meta">{{ __('forum_social.cannot_send_hint') }}</p>
@endunless
<ul class="jf-forum-list jf-forum-social-list">
    @forelse ($conversations as $conversation)
        @php
            $peerName = $conversation->peer?->username ?? __('front.forum.unknown_user');
            $last = $conversation->visibleLastMessage();
            $url = route('front.forum.my.messages.show', ['id' => $conversation->peer_id]);
        @endphp
        <li class="{{ $conversation->unread_count > 0 ? 'is-unread' : '' }}">
            <span class="jf-forum-avatar" aria-hidden="true">{{ \App\Support\Forum\ForumLayout::initial($peerName) }}</span>
            <div class="jf-forum-social-main">
                <a class="jf-forum-strong" href="{{ $url }}">{{ $peerName }}</a>
                @if ($conversation->unread_count > 0)
                    <b class="jf-forum-badge jf-forum-social-badge" aria-label="{{ __('forum_social.unread', ['n' => $conversation->unread_count]) }}">{{ $conversation->unread_count }}</b>
                @endif
                <p class="jf-forum-meta">
                    @if (! $last)
                        {{ __('forum_social.no_messages') }}
                    @elseif ($last->isRemoved())
                        {{ __('forum_social.message_removed') }}
                    @else
                        {{ \Illuminate\Support\Str::limit($last->body, 60) }}
                    @endif
                </p>
            </div>
            <div class="jf-forum-social-side">
                <span class="jf-forum-meta">{{ $conversation->last_message_at?->diffForHumans() }}</span>
                <form method="post" action="{{ route('front.forum.my.messages.hide', ['id' => $conversation->peer_id]) }}">
                    @csrf
                    <button class="jf-forum-link" type="submit">{{ __('forum_social.hide') }}</button>
                </form>
            </div>
        </li>
    @empty
        <li class="jf-forum-empty">{{ __('forum_social.empty_inbox') }}</li>
    @endforelse
</ul>
<div class="jf-forum-pager">{{ $conversations->links() }}</div>
@endsection
