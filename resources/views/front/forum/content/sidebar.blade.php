@php
    $hotTags = \App\Support\Forum\Content\ForumTags::limit() > 0
        ? \App\Support\Forum\Content\ForumTags::popular($profile ?? null, 12)
        : collect();
@endphp
@if ($hotTags->isNotEmpty())
    <section class="jf-forum-panel jf-forum-hottags">
        <header class="jf-forum-panel__head">
            <h2>{{ __('forum_content.hot_tags') }}</h2>
            <a href="{{ route('front.forum.tags') }}">{{ __('forum_content.all_tags') }}</a>
        </header>
        <div class="jf-forum-tagcloud">
            @foreach ($hotTags as $hotTag)
                <a class="jf-forum-tag jf-forum-hashtag" href="{{ route('front.forum.tag', ['id' => $hotTag->id]) }}">#{{ $hotTag->name }} <small>{{ $hotTag->thread_count }}</small></a>
            @endforeach
        </div>
    </section>
@endif
