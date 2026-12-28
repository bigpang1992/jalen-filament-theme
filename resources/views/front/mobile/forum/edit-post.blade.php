@extends('front.mobile.layouts.app')

@php
    $title = __('front.forum.edit');
    $mobileBack = route('front.forum.thread', ['id' => $post->thread_id]);
@endphp

@section('content')
<x-m::page class="jf-m-forum-page" :title="$title">
    <a class="jf-m-forum-textlink" href="{{ $mobileBack }}">{{ $post->thread->title }}</a>
    <section class="jf-m-card jf-forum-compose jf-m-forum-compose">
        <form class="jf-m-form" id="jf-m-forum-compose" method="post" enctype="multipart/form-data" action="{{ route('front.forum.post.update', ['id' => $post->id]) }}">
            @csrf
            <x-m::field :label="__('front.forum.body')">
                <textarea class="jf-m-forum-editor" name="body" rows="10" maxlength="20000" required>{{ old('body', $post->body) }}</textarea>
            </x-m::field>
            @include('front.forum.partials.upload')
            @includeIf('front.forum.content.reply-fields')
        </form>
    </section>
</x-m::page>
@endsection

@section('mobile_actions')
    <x-m::button variant="primary" form="jf-m-forum-compose">{{ __('front.forum.save') }}</x-m::button>
@endsection
