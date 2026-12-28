@extends('front.mobile.layouts.app')

@php
    $title = '#'.$tag->name;
    $mobileBack = route('front.forum.tags');
@endphp

@section('content')
<x-m::page class="jf-m-forum-page" :title="$title" :lead="__('forum_content.tag_threads', ['n' => $threads->total()])">
    <nav class="jf-m-forum-crumb" aria-label="{{ __('forum_content.tags') }}">
        <a href="{{ $mobileBack }}">{{ __('forum_content.tags') }}</a>
        <x-m::icon name="next" size="12" />
        <span>{{ $tag->name }}</span>
    </nav>
    @include('front.mobile.forum.partials.threads', ['threads' => $threads, 'withExcerpt' => true])
    {{ $threads->links('front.mobile.pagination') }}
</x-m::page>
@endsection
