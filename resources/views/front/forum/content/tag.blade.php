@extends('front.layouts.app')

@php $title = '#'.$tag->name; @endphp

@section('content')
<div class="jf-container jf-forum-page">
    @include('front.forum.partials.flash')
    <nav class="jf-forum-crumb">
        <a href="{{ route('front.forum.tags') }}">{{ __('forum_content.tags') }}</a>
        <span>/</span>
        <span>{{ $tag->name }}</span>
    </nav>
    <div class="jf-forum-pagehead">
        <h1>{{ $title }}</h1>
        <span class="jf-forum-meta">{{ __('forum_content.tag_threads', ['n' => $threads->total()]) }}</span>
    </div>
    <section class="jf-forum-panel">
        @include('front.forum.partials.threads', ['threads' => $threads, 'withExcerpt' => true])
    </section>
    <div class="jf-forum-pager">{{ $threads->links() }}</div>
</div>
@endsection
