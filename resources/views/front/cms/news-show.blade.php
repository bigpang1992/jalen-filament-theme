@extends('front.layouts.app')

@php
    $title = $article->t('seo_title') ?: $article->t('title');
    $description = $article->t('seo_description') ?: ($article->t('excerpt') ?: __('front.meta.default_description'));
    $corpUi = \App\Support\FrontSkin::usesCorpUi();
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('css/front-site.css') }}">
    @if ($corpUi)
        <link rel="stylesheet" href="{{ asset('css/front-corp.css') }}">
    @endif
@endpush

@section('content')
@include('front.cms.partials-banner', [
    'bannerTitle' => __('front.cms.news'),
    'bannerCrumbs' => [
        ['label' => __('front.cms.news'), 'url' => route('front.cms.news')],
        ['label' => $article->t('title')],
    ],
])
<article class="jf-container jf-site-article">
    <p class="jf-site-kicker">{{ $article->t('category') ?: __('front.cms.news') }}</p>
    <h1>{{ $article->t('title') }}</h1>
    @if ($article->published_at)
        <p class="jf-site-meta">{{ $article->published_at->format($corpUi ? 'Y / m / d' : 'Y-m-d') }}</p>
    @endif
    @if ($cover = \App\Support\CmsMedia::url($article->cover))
        <img class="jf-site-cover" src="{{ $cover }}" alt="">
    @endif
    <div class="jf-site-body">{!! $article->t('body') !!}</div>
    <nav class="jf-site-adjacent" aria-label="{{ __('front.cms.news') }}">
        @if ($prev ?? null)
            <a href="{{ route('front.cms.news.show', ['slug' => $prev->slug]) }}">{{ __('front.cms.prev_article') }}：{{ $prev->t('title') }}</a>
        @endif
        @if ($next ?? null)
            <a href="{{ route('front.cms.news.show', ['slug' => $next->slug]) }}">{{ __('front.cms.next_article') }}：{{ $next->t('title') }}</a>
        @endif
    </nav>
    <p><a href="{{ route('front.cms.news') }}">{{ __('front.cms.back_news') }}</a></p>
</article>
@endsection
