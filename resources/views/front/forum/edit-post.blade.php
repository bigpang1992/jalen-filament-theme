@extends('front.layouts.app')

@php
    $title = __('front.forum.edit');
@endphp

@section('content')
<div class="jf-container jf-forum-page jf-forum-page--narrow">
    @include('front.forum.partials.flash')
    <div class="jf-forum-pagehead">
        <div>
            <h1>{{ $title }}</h1>
            <p class="jf-forum-meta"><a href="{{ route('front.forum.thread', ['id' => $post->thread_id]) }}">{{ $post->thread->title }}</a></p>
        </div>
    </div>
    <section class="jf-forum-panel jf-forum-compose">
        <form class="jf-forum-form" method="post" enctype="multipart/form-data" action="{{ route('front.forum.post.update', ['id' => $post->id]) }}">
            @csrf
            <label class="jf-forum-field">
                <span>{{ __('front.forum.body') }}</span>
                <textarea name="body" rows="10" maxlength="20000" required>{{ old('body', $post->body) }}</textarea>
            </label>
            @include('front.forum.partials.upload')
            @includeIf('front.forum.content.reply-fields')
            <button class="jf-forum-btn" type="submit">{{ __('front.forum.save') }}</button>
        </form>
    </section>
</div>
@endsection
