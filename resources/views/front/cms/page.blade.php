@extends('front.layouts.app')

@php
    $title = $page->t('seo_title') ?: $page->t('title');
    $description = $page->t('seo_description') ?: ($page->t('excerpt') ?: __('front.meta.default_description'));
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
    'bannerTitle' => $page->t('title'),
    'bannerCrumbs' => [['label' => $page->t('title')]],
])
<article class="jf-container jf-site-article">
    @include('front.cms.partials-flash')
    @unless ($corpUi)
        <h1>{{ $page->t('title') }}</h1>
    @endunless
    @if ($corpUi && ($page->kind === 'about' || $page->slug === 'about'))
        <p class="jf-corp-kicker">{{ __('front.cms.since') }}</p>
        <p class="jf-corp-claim">{{ __('front.cms.about_claim') }}</p>
    @endif
    @if ($page->t('excerpt'))
        <p class="jf-site-lead">{{ $page->t('excerpt') }}</p>
    @endif
    @if (($stats ?? []) !== [])
        <section class="jf-site-stats jf-site-stats--inline" aria-label="{{ __('front.cms.stats') }}">
            <div class="jf-site-stats__grid">
                @foreach ($stats as $stat)
                    <div>
                        <strong>{{ $stat['value'] }}</strong>
                        <span>{{ $stat['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
    @if ($cover = \App\Support\CmsMedia::url($page->cover))
        <img class="jf-site-cover" src="{{ $cover }}" alt="">
    @endif
    <div class="jf-site-body">{!! $page->t('body') !!}</div>
</article>
@endsection
