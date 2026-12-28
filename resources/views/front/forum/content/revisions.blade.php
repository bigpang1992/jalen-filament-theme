@extends('front.layouts.app')

@php
    use App\Support\Forum\Content\ForumPostRenderer;
    use App\Support\Forum\ForumProfiles;
@endphp

@section('content')
<div class="jf-container jf-forum-page jf-forum-page--narrow">
    @include('front.forum.partials.flash')
    <div class="jf-forum-pagehead">
        <div>
            <h1>{{ $title }}</h1>
            <p class="jf-forum-meta"><a href="{{ route('front.forum.thread', ['id' => $thread->id]) }}#p{{ $post->id }}">{{ $thread->title }}</a> · #{{ $post->floor }}</p>
        </div>
    </div>
    @forelse ($revisions as $revision)
        <article class="jf-forum-panel jf-forum-revision">
            <header class="jf-forum-revision__head">
                <span class="jf-forum-strong">{{ $revision->title ?: __('forum_content.revision_reply') }}</span>
                <span class="jf-forum-meta">
                    {{ $revision->editor ? ForumProfiles::displayName($revision->editor) : __('forum_content.revision_admin') }}
                    · {{ $revision->created_at?->format('Y-m-d H:i') }}
                </span>
            </header>
            <div class="jf-forum-content">{!! ForumPostRenderer::revealed((string) $revision->body) !!}</div>
        </article>
    @empty
        <section class="jf-forum-panel"><p class="jf-forum-empty">{{ __('forum_content.no_revisions') }}</p></section>
    @endforelse
    <div class="jf-forum-pager">{{ $revisions->links() }}</div>
</div>
@endsection
