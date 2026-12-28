@if ($thread->bounty > 0)
    <span class="jf-forum-tag jf-forum-tag--bounty">{{ __('front.forum.bounty_tag', ['n' => $thread->bounty]) }}</span>
@endif
