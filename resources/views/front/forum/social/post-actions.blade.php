@php
    $socialAuthor = $post->relationLoaded('author') && $post->author?->relationLoaded('forumProfile') ? $post->author->forumProfile : null;
    $socialShow = $interactive && ! $mine && $socialAuthor
        && $profile->effectiveStatus() === \App\Models\Forum\ForumProfile::ACTIVE
        && ! $socialAuthor->isBanned()
        && $socialAuthor->pm_policy !== \App\Enums\Forum\ForumPmPolicy::None->value
        && ! in_array((int) $post->customer_id, $blockedIds ?? [], true)
        && \App\Support\Forum\Social\ForumMessagePolicy::showsEntry($profile);
@endphp
@if ($socialShow)
    <a class="jf-forum-link" href="{{ route('front.forum.my.messages.show', ['id' => $post->customer_id]) }}">{{ __('forum_social.message') }}</a>
@endif
