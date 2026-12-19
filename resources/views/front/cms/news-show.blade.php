@extends('front.layouts.app')

@php
    $title = $article->t('seo_title') ?: $article->t('title');
    $description = $article->t('seo_description') ?: ($article->t('excerpt') ?: __('front.meta.default_description'));
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('css/front-site.css') }}">
@endpush

@section('content')
<article class="jf-container jf-site-article">
    <p class="jf-site-kicker">{{ $article->t('category') ?: __('front.cms.news') }}</p>
    <h1>{{ $article->t('title') }}</h1>
    @if ($article->published_at)
        <p class="jf-site-meta">{{ $article->published_at->format('Y-m-d') }}</p>
    @endif
    @if ($cover = \App\Support\CmsMedia::url($article->cover))
        <img class="jf-site-cover" src="{{ $cover }}" alt="">
    @endif
    <div class="jf-site-body">{!! $article->t('body') !!}</div>
    <p><a href="{{ route('front.cms.news') }}">{{ __('front.cms.back_news') }}</a></p>
</article>
@endsection
