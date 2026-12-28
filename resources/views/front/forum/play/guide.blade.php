@extends('front.layouts.app')

@php
    $title = __('front.forum.nav_guide');
@endphp

@section('content')
<div class="jf-container jf-forum-page">
    @include('front.forum.partials.flash')
    <div class="jf-forum-pagehead"><h1>{{ $title }}</h1></div>
    <section class="jf-forum-panel">
        <div class="jf-forum-filters">
            <nav class="jf-forum-tabs" aria-label="{{ $title }}">
                @foreach ($tabs as $option)
                    <a class="{{ $tab === $option ? 'is-active' : '' }}" href="{{ route('front.forum.guide', ['tab' => $option->value]) }}">{{ $option->label() }}</a>
                @endforeach
            </nav>
        </div>
        @include('front.forum.partials.threads', ['threads' => $threads])
    </section>
    <div class="jf-forum-pager">{{ $threads->links() }}</div>
</div>
@endsection
