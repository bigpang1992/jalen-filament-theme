@extends('front.layouts.app')

@php
    $title = $case->t('seo_title') ?: $case->t('title');
    $description = $case->t('seo_description') ?: ($case->t('excerpt') ?: __('front.meta.default_description'));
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
    'bannerTitle' => $case->t('title'),
    'bannerCrumbs' => [
        ['label' => __('front.cms.cases'), 'url' => route('front.cms.cases')],
        ['label' => $case->t('title')],
    ],
])
<article class="jf-container jf-site-article">
    <p class="jf-site-kicker">{{ $case->t('client') ?: __('front.cms.cases') }}</p>
    @unless ($corpUi)
        <h1>{{ $case->t('title') }}</h1>
    @endunless
    @if ($cover = \App\Support\CmsMedia::url($case->cover))
        <img class="jf-site-cover" src="{{ $cover }}" alt="">
    @endif
    <div class="jf-site-body">{!! $case->t('body') !!}</div>
    <p><a href="{{ route('front.cms.cases') }}">{{ __('front.cms.back_cases') }}</a></p>
</article>
@endsection
