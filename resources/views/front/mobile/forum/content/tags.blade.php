@extends('front.mobile.layouts.app')

@php
    $title = __('forum_content.tags');
    $mobileBack = route('front.forum.index');
@endphp

@section('content')
<x-m::page class="jf-m-forum-page" :title="$title">
    @if ($tags->isEmpty())
        <x-m::empty :message="__('forum_content.no_tags')" />
    @else
        <div class="jf-m-card jf-m-forum-cloud">
            @foreach ($tags as $item)
                <a class="jf-m-forum-cloud__item jf-m-forum-cloud__item--{{ (int) ceil($item->thread_count / $peak * 3) }}" href="{{ route('front.forum.tag', ['id' => $item->id]) }}">#{{ $item->name }} <small>{{ $item->thread_count }}</small></a>
            @endforeach
        </div>
    @endif
</x-m::page>
@endsection
