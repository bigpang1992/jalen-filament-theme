@extends('front.layouts.app')

@php
    $title = $product->t('seo_title') ?: $product->t('title');
    $description = $product->t('seo_description') ?: ($product->t('excerpt') ?: __('front.meta.default_description'));
    $gallery = is_array($product->gallery) ? $product->gallery : [];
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
    'bannerTitle' => $product->t('title'),
    'bannerCrumbs' => array_values(array_filter([
        ['label' => __('front.cms.products'), 'url' => route('front.cms.products')],
        $product->category ? ['label' => $product->category->t('title'), 'url' => route('front.cms.products', ['category' => $product->category->slug])] : null,
        ['label' => $product->t('title')],
    ])),
])
<article class="jf-container jf-site-article">
    <p class="jf-site-kicker">{{ $product->category?->t('title') ?: __('front.cms.products') }}</p>
    @unless ($corpUi)
        <h1>{{ $product->t('title') }}</h1>
    @endunless
    @if ($product->t('excerpt'))
        <p class="jf-site-lead">{{ $product->t('excerpt') }}</p>
    @endif
    <img class="jf-site-cover" src="{{ \App\Support\OfficialPlaceholder::productCover($product->cover, $product->category?->slug) }}" alt="">
    @if ($gallery !== [])
        <div class="jf-site-gallery">
            @foreach ($gallery as $path)
                @if ($url = \App\Support\CmsMedia::url(is_string($path) ? $path : null))
                    <img src="{{ $url }}" alt="">
                @endif
            @endforeach
        </div>
    @endif
    @if ($product->specLines() !== [])
        <section class="jf-site-specs">
            <h2>{{ __('front.cms.specs') }}</h2>
            <ul>
                @foreach ($product->specLines() as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ul>
        </section>
    @endif
    <div class="jf-site-body">{!! $product->t('body') !!}</div>
    <p class="jf-site-actions">
        <a class="jf-btn jf-btn--primary" href="{{ route('front.cms.contact', ['subject' => $product->t('title')]) }}">{{ __('front.cms.inquire') }}</a>
        <a href="{{ route('front.cms.products') }}">{{ __('front.cms.back_products') }}</a>
    </p>
</article>

@if ($related->isNotEmpty())
    <section class="jf-container jf-site-section">
        <div class="jf-site-section__head">
            <h2>{{ __('front.cms.related_products') }}</h2>
        </div>
        <div class="jf-site-grid">
            @foreach ($related as $item)
                <a class="jf-site-card" href="{{ route('front.cms.products.show', ['slug' => $item->slug]) }}">
                    @if ($cover = \App\Support\CmsMedia::url($item->cover))
                        <img src="{{ $cover }}" alt="">
                    @endif
                    <h3>{{ $item->t('title') }}</h3>
                    <p>{{ $item->t('excerpt') }}</p>
                </a>
            @endforeach
        </div>
    </section>
@endif
@endsection
