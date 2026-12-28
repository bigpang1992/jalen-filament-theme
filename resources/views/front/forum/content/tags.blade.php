@extends('front.layouts.app')

@php $title = __('forum_content.tags'); @endphp

@section('content')
<div class="jf-container jf-forum-page">
    @include('front.forum.partials.flash')
    <div class="jf-forum-pagehead"><h1>{{ $title }}</h1></div>
    <section class="jf-forum-panel">
        @if ($tags->isEmpty())
            <p class="jf-forum-empty">{{ __('forum_content.no_tags') }}</p>
        @else
            <div class="jf-forum-tagcloud jf-forum-tagcloud--page">
                @foreach ($tags as $item)
                    <a class="jf-forum-tag jf-forum-hashtag jf-forum-hashtag--{{ (int) ceil($item->thread_count / $peak * 3) }}" href="{{ route('front.forum.tag', ['id' => $item->id]) }}">#{{ $item->name }} <small>{{ $item->thread_count }}</small></a>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
