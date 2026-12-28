@php $own = $message->sender_id === $me; @endphp
<li @class(['jf-m-account-msg', 'is-own' => $own]) id="m{{ $message->id }}">
    @unless ($own)
        <span class="jf-m-avatar jf-m-account-msg__avatar" aria-hidden="true">{{ \App\Support\Forum\ForumLayout::initial((string) $peer->username) }}</span>
    @endunless
    <div class="jf-m-account-msg__col">
        <p @class(['jf-m-account-bubble', 'is-removed' => $message->isRemoved()])>{{ $message->isRemoved() ? __('forum_social.message_removed') : $message->body }}</p>
        <div class="jf-m-account-msg__meta">
            <time dir="ltr">{{ $message->created_at?->format('Y-m-d H:i') }}</time>
            @if ($own && ! $message->isRemoved())
                <span>{{ __($message->read_at ? 'forum_social.read' : 'forum_social.unread_state') }}</span>
            @endif
            @if (! $own && ! $message->isRemoved())
                @if (in_array((int) $message->id, $reported, true))
                    <span>{{ __('forum_social.reported') }}</span>
                @else
                    <details class="jf-m-account-report">
                        <summary>{{ __('forum_social.report') }}</summary>
                        <form class="jf-m-form" method="post" action="{{ route('front.forum.my.messages.report', ['message' => $message->id]) }}">
                            @csrf
                            <input type="text" name="reason" required minlength="2" maxlength="255" placeholder="{{ __('forum_social.report_reason') }}" aria-label="{{ __('forum_social.report_reason') }}" enterkeyhint="send">
                            <x-m::button variant="primary" size="sm">{{ __('forum_social.submit') }}</x-m::button>
                        </form>
                    </details>
                @endif
            @endif
        </div>
    </div>
</li>
