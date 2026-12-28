<form method="post" action="{{ route('front.forum.social.'.$action, ['id' => $target]) }}" @if ($action === 'block') data-forum-confirm="{{ __('forum_social.confirm_block') }}" @endif>
    @csrf
    <button class="jf-forum-btn jf-forum-btn--sm {{ $action === 'follow' ? '' : 'jf-forum-btn--ghost' }}" type="submit">{{ __('forum_social.'.$action) }}</button>
</form>
