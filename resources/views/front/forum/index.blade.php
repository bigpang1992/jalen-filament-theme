@extends('front.layouts.app')

@section('content')
<div class="jf-container jf-forum-page">
    @include('front.forum.partials.flash')
    <div class="jf-forum-pagehead">
        <h1>{{ __('front.forum.boards') }}</h1>
        <a class="jf-forum-btn" href="{{ route('front.forum.create') }}">{{ __('front.forum.new_thread') }}</a>
    </div>
    <div class="jf-forum-grid">
        <div class="jf-forum-col">
            @include('front.forum.partials.boards')
            <section class="jf-forum-panel">
                <header class="jf-forum-panel__head">
                    <h2>{{ __('front.forum.latest') }}</h2>
                    @if (Route::has('front.forum.guide'))
                        <a href="{{ route('front.forum.guide') }}">{{ __('front.forum.more') }}</a>
                    @endif
                </header>
                @include('front.forum.partials.threads', ['threads' => $latest])
            </section>
        </div>
        <aside class="jf-forum-side">
            @include('front.forum.partials.sidebar')
        </aside>
    </div>
</div>
@endsection
