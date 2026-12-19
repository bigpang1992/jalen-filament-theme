@extends('front.layouts.app')

@php
    $title = __('front.cms.search');
    $description = __('front.cms.search_lead');
    $corpUi = \App\Support\FrontSkin::usesCorpUi();
    $groups = [
        'pages' => __('front.cms.search_pages'),
        'articles' => __('front.cms.news'),
        'products' => __('front.cms.products'),
        'cases' => __('front.cms.cases'),
    ];
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('css/front-site.css') }}">
    @if ($corpUi)
        <link rel="stylesheet" href="{{ asset('css/front-corp.css') }}">
    @endif
@endpush

@section('content')
@include('front.cms.partials-banner', [
    'bannerTitle' => __('front.cms.search'),
    'bannerCrumbs' => [['label' => __('front.cms.search')]],
])
<section class="jf-container jf-site-section">
    @unless ($corpUi)
        <h1>{{ __('front.cms.search') }}</h1>
    @endunless
    <p class="jf-site-lead">{{ __('front.cms.search_lead') }}</p>
    <form class="jf-site-search" method="get" action="{{ route('front.cms.search') }}">
        <label class="jf-skip" for="jf-search-q">{{ __('front.cms.search') }}</label>
        <input id="jf-search-q" type="search" name="q" value="{{ $term }}" maxlength="80" placeholder="{{ __('front.cms.search_placeholder') }}">
        <button class="jf-btn jf-btn--primary" type="submit">{{ __('front.cms.search_submit') }}</button>
    </form>

    @if ($term === '')
        <p>{{ __('front.cms.search_empty_query') }}</p>
    @else
        @php $hit = false; @endphp
        @foreach ($groups as $key => $label)
            @if (($results[$key] ?? collect())->isNotEmpty())
                @php $hit = true; @endphp
                <section class="jf-site-search-group">
                    <h2>{{ $label }}</h2>
                    <div class="jf-site-list">
                        @foreach ($results[$key] as $row)
                            @php
                                $url = match ($key) {
                                    'pages' => in_array($row->slug, ['home'], true) || $row->kind === 'home'
                                        ? route('front.home')
                                        : (in_array($row->slug, ['about'], true) || $row->kind === 'about'
                                            ? route('front.about')
                                            : route('front.cms.page', ['slug' => $row->slug])),
                                    'articles' => route('front.cms.news.show', ['slug' => $row->slug]),
                                    'products' => route('front.cms.products.show', ['slug' => $row->slug]),
                                    default => route('front.cms.cases.show', ['slug' => $row->slug]),
                                };
                            @endphp
                            <a class="jf-site-row" href="{{ $url }}">
                                <div>
                                    <h3>{{ $row->t('title') }}</h3>
                                    <p>{{ $row->t('excerpt') }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach
        @if (! $hit)
            <p>{{ __('front.cms.search_none') }}</p>
        @endif
    @endif
</section>
@endsection
