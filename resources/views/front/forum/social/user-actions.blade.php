@php $socialTarget = (int) $user->customer_id; @endphp
<div class="jf-forum-social-user">
    <p class="jf-forum-meta jf-forum-social-counts">
        <span><b>{{ (int) $user->follower_count }}</b> {{ __('forum_social.followers') }}</span>
        <span><b>{{ (int) $user->following_count }}</b> {{ __('forum_social.following') }}</span>
        @if (! empty($social['online']))<span class="jf-forum-social-dot">{{ __('forum_social.is_online') }}</span>@endif
        @if (! empty($social['followed_by']))
            <span class="jf-forum-tag">{{ __(! empty($social['following']) ? 'forum_social.friend' : 'forum_social.follows_you') }}</span>
        @endif
    </p>
    @if ($viewer && empty($social['is_self']))
        <div class="jf-forum-actions">
            @if (! empty($social['blocked']))
                @include('front.forum.social.action-form', ['action' => 'unblock', 'target' => $socialTarget])
            @else
                @if (! empty($social['following']))
                    @include('front.forum.social.action-form', ['action' => 'unfollow', 'target' => $socialTarget])
                @elseif (empty($social['blocked_by']))
                    @include('front.forum.social.action-form', ['action' => 'follow', 'target' => $socialTarget])
                @endif
                @if (! empty($social['can_message']))
                    <a class="jf-forum-btn jf-forum-btn--sm jf-forum-btn--ghost" href="{{ route('front.forum.my.messages.show', ['id' => $socialTarget]) }}">{{ __('forum_social.message') }}</a>
                @endif
                @include('front.forum.social.action-form', ['action' => 'block', 'target' => $socialTarget])
            @endif
        </div>
    @endif
</div>
