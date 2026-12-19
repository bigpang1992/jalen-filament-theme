@extends('front.layouts.app')

@php
    $title = $page?->t('seo_title') ?: ($page?->t('title') ?: __('front.home.title'));
    $description = $page?->t('seo_description') ?: ($page?->t('excerpt') ?: __('front.meta.home_description'));
    $skin = $skin ?? null;
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('css/front-site.css') }}">
    @if ($skin)
        <link rel="stylesheet" href="{{ asset('css/front-templates.css') }}">
    @endif
@endpush

@section('content')
@if ($skin)
    @php
        $live = \App\Support\FrontSkin::liveTemplate($skin, [
            'brand' => $siteName,
            'headline' => $page?->t('title'),
            'lead' => $page?->t('excerpt') ?: strip_tags((string) $page?->t('body')),
        ]);
    @endphp
    <div class="jf-container jf-skin-live">
        @include('front.templates.previews.shell', [
            'template' => $live,
            'siteName' => $siteName,
            'live' => true,
        ])
    </div>
@else
    <section class="jf-site-hero">
        <div class="jf-container">
            <p class="jf-site-kicker">{{ $siteName }}</p>
            <h1>{{ $page?->t('title') ?: $siteName }}</h1>
            <p class="jf-site-lead">{{ $page?->t('excerpt') ?: __('front.cms.home_lead') }}</p>
            <div class="jf-hero__actions">
                <a class="jf-btn jf-btn--primary" href="{{ route('front.cms.contact') }}">{{ __('front.cms.contact') }}</a>
                <a class="jf-btn jf-btn--ghost" href="{{ route('front.cms.cases') }}">{{ __('front.cms.cases') }}</a>
            </div>
        </div>
    </section>
@endif

@if ($page?->t('body'))
    <section class="jf-container jf-site-body">
        {!! $page->t('body') !!}
    </section>
@endif

@if (($articles ?? collect())->isNotEmpty())
    <section class="jf-container jf-site-section">
        <div class="jf-site-section__head">
            <h2>{{ __('front.cms.news') }}</h2>
            <a href="{{ route('front.cms.news') }}">{{ __('front.cms.more') }}</a>
        </div>
        <div class="jf-site-grid">
            @foreach ($articles as $article)
                <a class="jf-site-card" href="{{ route('front.cms.news.show', ['slug' => $article->slug]) }}">
                    @if ($cover = \App\Support\CmsMedia::url($article->cover))
                        <img src="{{ $cover }}" alt="">
                    @endif
                    <h3>{{ $article->t('title') }}</h3>
                    <p>{{ $article->t('excerpt') }}</p>
                </a>
            @endforeach
        </div>
    </section>
@endif

@if (($cases ?? collect())->isNotEmpty())
    <section class="jf-container jf-site-section">
        <div class="jf-site-section__head">
            <h2>{{ __('front.cms.cases') }}</h2>
            <a href="{{ route('front.cms.cases') }}">{{ __('front.cms.more') }}</a>
        </div>
        <div class="jf-site-grid">
            @foreach ($cases as $case)
                <a class="jf-site-card" href="{{ route('front.cms.cases.show', ['slug' => $case->slug]) }}">
                    @if ($cover = \App\Support\CmsMedia::url($case->cover))
                        <img src="{{ $cover }}" alt="">
                    @endif
                    <h3>{{ $case->t('title') }}</h3>
                    <p>{{ $case->t('excerpt') }}</p>
                </a>
            @endforeach
        </div>
    </section>
@endif
@endsection
