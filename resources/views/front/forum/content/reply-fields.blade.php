@php
    use App\Support\Forum\Content\ForumAttachments;
    use App\Support\Forum\ForumProfiles;
    use App\Support\Forum\ForumSettings;

    $replyProfile = $profile ?? ForumProfiles::current();
    $replyPost = $post ?? null;
@endphp
@if ($replyProfile)
    @if (ForumSettings::bool('hide_enabled'))
        <small class="jf-forum-meta">{{ __('forum_content.hide_hint') }}</small>
    @endif
    @include('front.forum.content.attachment-fields', [
        'attachProfile' => $replyProfile,
        'existingFiles' => $replyPost ? ForumAttachments::forPost((int) $replyPost->id) : collect(),
    ])
@endif
