@if ($mine)
    <a class="jf-forum-link" href="{{ $post->is_first ? route('front.forum.edit', ['id' => $thread->id]) : route('front.forum.post.edit', ['id' => $post->id]) }}">{{ __('front.forum.edit') }}</a>
    <form method="post" action="{{ route('front.forum.post.delete', ['id' => $post->id]) }}" data-forum-confirm="{{ __('front.forum.confirm_delete') }}">
        @csrf
        <button class="jf-forum-link jf-forum-link--danger" type="submit">{{ __('front.forum.delete') }}</button>
    </form>
@endif
@if ($interactive && ! $mine)
    <details class="jf-forum-report">
        <summary class="jf-forum-link">{{ __('front.forum.report') }}</summary>
        <form class="jf-forum-form" method="post" action="{{ route('front.forum.report', ['id' => $post->id]) }}">
            @csrf
            <input type="text" name="reason" required minlength="2" maxlength="255" placeholder="{{ __('front.forum.report_reason') }}" aria-label="{{ __('front.forum.report_reason') }}">
            <button class="jf-forum-btn jf-forum-btn--sm" type="submit">{{ __('front.forum.submit') }}</button>
        </form>
    </details>
@endif
@includeIf('front.forum.content.post-actions')
@includeIf('front.forum.play.post-actions')
@includeIf('front.forum.social.post-actions')
@if ($isModerator && ! $post->is_first)
    <form class="jf-forum-inline" method="post" action="{{ route('front.forum.moderate.post', ['id' => $post->id]) }}">
        @csrf
        @unless ($post->isPublished())
            <button class="jf-forum-link" name="action" value="approve">{{ __('front.forum.mod_approve') }}</button>
            <button class="jf-forum-link" name="action" value="reject">{{ __('front.forum.mod_reject') }}</button>
        @endunless
        <button class="jf-forum-link jf-forum-link--danger" name="action" value="delete">{{ __('front.forum.mod_delete') }}</button>
    </form>
@endif
