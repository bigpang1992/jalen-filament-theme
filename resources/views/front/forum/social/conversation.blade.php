@extends('front.forum.my.layout')

@section('account')
<div class="jf-forum-social-bar">
    <a class="jf-forum-link" href="{{ route('front.forum.my.messages') }}">{{ __('forum_social.back_to_inbox') }}</a>
    @unless ($peer->isBanned())
        <a class="jf-forum-link" href="{{ route('front.forum.user', ['id' => $peerId]) }}">{{ __('forum_social.view_profile') }}</a>
    @endunless
    @if ($member)
        <form method="post" action="{{ route('front.forum.my.messages.clear', ['id' => $peerId]) }}" data-forum-confirm="{{ __('forum_social.confirm_clear') }}">
            @csrf
            <button class="jf-forum-link jf-forum-link--danger" type="submit">{{ __('forum_social.clear') }}</button>
        </form>
        <form method="post" action="{{ route('front.forum.my.messages.hide', ['id' => $peerId]) }}">
            @csrf
            <button class="jf-forum-link" type="submit">{{ __('forum_social.hide') }}</button>
        </form>
    @endif
</div>

@if ($messages && $messages->hasPages())
    <div class="jf-forum-pager">{{ $messages->links() }}</div>
@endif

<ol class="jf-forum-social-chat">
    @forelse ($messages ? $messages->getCollection()->reverse() : [] as $message)
        @php $own = $message->sender_id === $me; @endphp
        <li class="jf-forum-social-msg {{ $own ? 'is-own' : '' }}" id="m{{ $message->id }}">
            <p class="jf-forum-social-bubble {{ $message->isRemoved() ? 'is-removed' : '' }}">{{ $message->isRemoved() ? __('forum_social.message_removed') : $message->body }}</p>
            <div class="jf-forum-meta jf-forum-social-msgmeta">
                <span>{{ $message->created_at?->format('Y-m-d H:i') }}</span>
                @if ($own && ! $message->isRemoved())
                    <span>{{ __($message->read_at ? 'forum_social.read' : 'forum_social.unread_state') }}</span>
                @endif
                @if (! $own && ! $message->isRemoved())
                    @if (in_array((int) $message->id, $reported, true))
                        <span>{{ __('forum_social.reported') }}</span>
                    @else
                        <details class="jf-forum-report">
                            <summary class="jf-forum-link">{{ __('forum_social.report') }}</summary>
                            <form class="jf-forum-form" method="post" action="{{ route('front.forum.my.messages.report', ['message' => $message->id]) }}">
                                @csrf
                                <input type="text" name="reason" required minlength="2" maxlength="255" placeholder="{{ __('forum_social.report_reason') }}" aria-label="{{ __('forum_social.report_reason') }}">
                                <button class="jf-forum-btn jf-forum-btn--sm" type="submit">{{ __('forum_social.submit') }}</button>
                            </form>
                        </details>
                    @endif
                @endif
            </div>
        </li>
    @empty
        <li class="jf-forum-empty">{{ __('forum_social.no_messages') }}</li>
    @endforelse
</ol>

@if ($denial)
    <div class="jf-feedback jf-forum-social-denial">@include('front.partials.alert', ['type' => 'warning', 'message' => $denial])</div>
@else
    <form class="jf-forum-form jf-forum-social-compose" method="post" action="{{ route('front.forum.my.messages.send', ['id' => $peerId]) }}">
        @csrf
        <label class="jf-forum-field">
            <span>{{ __('forum_social.write_message') }}</span>
            <textarea name="body" rows="4" maxlength="{{ \App\Support\Forum\Social\ForumMessaging::MAX_LENGTH }}" required>{{ old('body') }}</textarea>
        </label>
        <button class="jf-forum-btn" type="submit">{{ __('forum_social.send') }}</button>
    </form>
@endif
@endsection
