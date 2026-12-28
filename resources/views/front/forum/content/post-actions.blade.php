@if ($profile && ($mine || $isModerator) && in_array((int) $post->id, $content['revised'] ?? [], true))
    <a class="jf-forum-link" href="{{ route('front.forum.revisions', ['id' => $post->id]) }}">{{ __('forum_content.revisions') }}</a>
@endif
