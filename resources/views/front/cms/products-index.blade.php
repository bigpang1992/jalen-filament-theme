@extends('front.layouts.app')

@php
    $title = $category?->t('title') ?: __('front.cms.products');
    $description = $category?->t('excerpt') ?: __('front.cms.products_lead');
    $corpUi = \App\Support\FrontSkin::usesCorpUi();
    $bannerCrumbs = [['label' => __('front.cms.products'), 'url' => route('front.cms.products')]];
    if ($category) {
        $bannerCrumbs[] = ['label' => $category->t('title')];
    }
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('css/front-site.css') }}">
    @if ($corpUi)
        <link rel="stylesheet" href="{{ asset('css/front-corp.css') }}">
    @endif
@endpush

@section('content')
@include('front.cms.partials-banner', [
    'bannerTitle' => $category?->t('title') ?: __('front.cms.products'),
    'bannerCrumbs' => $bannerCrumbs,
])
<section class="jf-container jf-site-section">
    @unless ($corpUi)
        <h1>{{ __('front.cms.products') }}</h1>
    @endunless
    <p class="jf-site-lead">{{ $category?->t('excerpt') ?: __('front.cms.products_lead') }}</p>

    @if ($categories->isNotEmpty())
        <nav class="jf-site-filters" aria-label="{{ __('front.cms.category') }}">
            <a class="jf-site-filter {{ $category ? '' : 'is-active' }}" href="{{ route('front.cms.products') }}">{{ __('front.cms.all_categories') }}</a>
            @foreach ($categories as $item)
                <a class="jf-site-filter {{ $category && $category->id === $item->id ? 'is-active' : '' }}" href="{{ route('front.cms.products', ['category' => $item->slug]) }}">{{ $item->t('title') }}</a>
            @endforeach
        </nav>
    @endif

    <div class="jf-site-grid">
        @forelse ($products as $product)
            <a class="jf-site-card" href="{{ route('front.cms.products.show', ['slug' => $product->slug]) }}">
                @if ($cover = \App\Support\CmsMedia::url($product->cover))
                    <img src="{{ $cover }}" alt="">
                @endif
                @if ($product->category)
                    <p class="jf-site-kicker">{{ $product->category->t('title') }}</p>
                @endif
                <h2>{{ $product->t('title') }}</h2>
                <p>{{ $product->t('excerpt') }}</p>
                <span class="jf-site-more">{{ __('front.cms.view_detail') }}</span>
            </a>
        @empty
            <p>{{ __('front.cms.empty') }}</p>
        @endforelse
    </div>
    <div class="jf-site-pager">{{ $products->links() }}</div>
</section>
@endsection
