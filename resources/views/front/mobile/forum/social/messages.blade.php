@extends('front.mobile.layouts.account')

@section('account')
@unless ($canSend)
    <p class="jf-m-account-notice">{{ __('forum_social.cannot_send_hint') }}</p>
@endunless
@if ($conversations->isEmpty())
    <x-m::empty :message="__('forum_social.empty_inbox')" />
@else
    <ul class="jf-m-list">
        @foreach ($conversations as $conversation)
            @php
                $peerName = $conversation->peer?->username ?? __('front.forum.unknown_user');
                $last = $conversation->visibleLastMessage();
                $url = route('front.forum.my.messages.show', ['id' => $conversation->peer_id]);
            @endphp
            <li @class(['jf-m-account-inbox', 'is-unread' => $conversation->unread_count > 0])>
                <a class="jf-m-account-inbox__open" href="{{ $url }}">
                    <span class="jf-m-avatar" aria-hidden="true">{{ \App\Support\Forum\ForumLayout::initial($peerName) }}</span>
                    <span class="jf-m-account-inbox__body">
                        <span class="jf-m-account-inbox__name">
                            <strong>{{ $peerName }}</strong>
                            @if ($conversation->unread_count > 0)
                                <b class="jf-m-count" aria-label="{{ __('forum_social.unread', ['n' => $conversation->unread_count]) }}">{{ $conversation->unread_count }}</b>
                            @endif
                        </span>
                        <span class="jf-m-account-inbox__preview">
                            @if (! $last)
                                {{ __('forum_social.no_messages') }}
                            @elseif ($last->isRemoved())
                                {{ __('forum_social.message_removed') }}
                            @else
                                {{ \Illuminate\Support\Str::limit($last->body, 60) }}
                            @endif
                        </span>
                    </span>
                </a>
                <div class="jf-m-account-inbox__side">
                    <span class="jf-m-muted">{{ $conversation->last_message_at?->diffForHumans() }}</span>
                    <form method="post" action="{{ route('front.forum.my.messages.hide', ['id' => $conversation->peer_id]) }}">
                        @csrf
                        <button class="jf-m-account-textbtn" type="submit">{{ __('forum_social.hide') }}</button>
                    </form>
                </div>
            </li>
        @endforeach
    </ul>
@endif
{{ $conversations->links('front.mobile.pagination') }}
@endsection
