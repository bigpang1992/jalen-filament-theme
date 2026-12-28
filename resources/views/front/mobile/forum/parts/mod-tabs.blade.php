<nav class="jf-m-segment" aria-label="{{ __('front.forum.moderate') }}">
    <a class="{{ $modTab === 'review' ? 'is-active' : '' }}" href="{{ route('front.forum.moderate') }}" @if ($modTab === 'review') aria-current="page" @endif>{{ __('front.forum.review_queue') }}</a>
    <a class="{{ $modTab === 'trash' ? 'is-active' : '' }}" href="{{ route('front.forum.moderate.trash') }}" @if ($modTab === 'trash') aria-current="page" @endif>{{ __('forum_play.trash') }}</a>
</nav>
