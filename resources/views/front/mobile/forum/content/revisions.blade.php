@extends('front.mobile.layouts.app')

@php
    use App\Support\Forum\Content\ForumPostRenderer;
    use App\Support\Forum\ForumProfiles;

    $mobileBack = route('front.forum.thread', ['id' => $thread->id]).'#p'.$post->id;
@endphp

@section('content')
<x-m::page class="jf-m-forum-page" :title="$title">
    <p class="jf-m-muted"><a class="jf-m-forum-textlink" href="{{ $mobileBack }}">{{ $thread->title }}</a> · #{{ $post->floor }}</p>
    @forelse ($revisions as $revision)
        <article class="jf-m-card jf-m-forum-revision">
            <header class="jf-m-forum-revision__head">
                <strong>{{ $revision->title ?: __('forum_content.revision_reply') }}</strong>
                <span class="jf-m-muted">
                    {{ $revision->editor ? ForumProfiles::displayName($revision->editor) : __('forum_content.revision_admin') }}
                    · {{ $revision->created_at?->format('Y-m-d H:i') }}
                </span>
            </header>
            <div class="jf-forum-content">{!! ForumPostRenderer::revealed((string) $revision->body) !!}</div>
        </article>
    @empty
        <x-m::empty :message="__('forum_content.no_revisions')" />
    @endforelse
    {{ $revisions->links('front.mobile.pagination') }}
</x-m::page>
@endsection
