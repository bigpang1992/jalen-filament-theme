@extends('front.layouts.app')

@php
    $title = __('front.cms.news');
    $description = __('front.cms.news_lead');
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('css/front-site.css') }}">
@endpush

@section('content')
<section class="jf-container jf-site-section">
    <h1>{{ __('front.cms.news') }}</h1>
    <p class="jf-site-lead">{{ __('front.cms.news_lead') }}</p>
    <div class="jf-site-list">
        @forelse ($articles as $article)
            <a class="jf-site-row" href="{{ route('front.cms.news.show', ['slug' => $article->slug]) }}">
                <div>
                    <h2>{{ $article->t('title') }}</h2>
                    <p>{{ $article->t('excerpt') }}</p>
                </div>
                <time>{{ optional($article->published_at)->format('Y-m-d') }}</time>
            </a>
        @empty
            <p>{{ __('front.cms.empty') }}</p>
        @endforelse
    </div>
    <div class="jf-site-pager">{{ $articles->links() }}</div>
</section>
@endsection
