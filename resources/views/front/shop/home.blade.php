@extends('front.layouts.app')

@php
    $title = __('front.nav.home');
    $description = __('front.shop.home_lead');
    $banner = $banners->first();
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-hero-wrap">
    <aside class="jf-mall-cats" aria-label="{{ __('front.shop.all_categories') }}">
        <h2>{{ __('front.shop.all_categories') }}</h2>
        <ul>
            @foreach ($categories as $category)
                <li>
                    <a href="{{ route('front.cms.products', ['category' => $category->slug]) }}">
                        {{ \App\Support\ShopCatalog::categoryName($category->slug, $category->name) }}
                    </a>
                </li>
            @endforeach
        </ul>
    </aside>
    <div class="jf-mall-hero">
        <img src="{{ $banner?->image ?: \App\Support\ShopPlaceholder::hero() }}" alt="">
        <div class="jf-mall-hero__copy">
            <h1>{{ $banner?->title ?: __('front.shop.hero_title') }}</h1>
            <p>{{ __('front.shop.home_lead') }}</p>
            <a class="jf-mall-btn" href="{{ $banner?->url ?: route('front.cms.products') }}">{{ __('front.shop.shop_now') }}</a>
        </div>
    </div>
</section>

@if ($seckills->isNotEmpty())
<section class="jf-container jf-mall-floor">
    <div class="jf-mall-floor__head">
        <h2>{{ __('front.shop.seckill') }}</h2>
        <a href="{{ route('front.shop.seckills') }}">{{ __('front.cms.more') }} ›</a>
    </div>
    <div class="jf-mall-grid">
        @foreach ($seckills as $seckill)
            @if ($seckill->product)
                @include('front.shop.partials-card', ['product' => $seckill->product, 'price' => $seckill->price])
            @endif
        @endforeach
    </div>
</section>
@endif

<section class="jf-container jf-mall-floor">
    <div class="jf-mall-floor__head">
        <h2>{{ __('front.shop.hot') }}</h2>
        <a href="{{ route('front.cms.products') }}">{{ __('front.cms.more') }} ›</a>
    </div>
    <div class="jf-mall-grid">
        @foreach ($featured as $product)
            @include('front.shop.partials-card', ['product' => $product])
        @endforeach
    </div>
</section>

<section class="jf-container jf-mall-floor">
    <div class="jf-mall-floor__head">
        <h2>{{ __('front.shop.newest') }}</h2>
        <a href="{{ route('front.cms.products', ['sort' => 'new']) }}">{{ __('front.cms.more') }} ›</a>
    </div>
    <div class="jf-mall-grid">
        @foreach ($newest as $product)
            @include('front.shop.partials-card', ['product' => $product])
        @endforeach
    </div>
</section>

<aside class="jf-mall-dock" aria-label="{{ __('front.shop.cart') }}">
    <a href="{{ route('front.shop.cart') }}">{{ __('front.shop.cart') }}</a>
    <a href="{{ route('front.shop.orders') }}">{{ __('front.shop.orders') }}</a>
    <a href="{{ route('front.shop.seckills') }}">{{ __('front.shop.seckill') }}</a>
    <a href="{{ \App\Support\ShopMember::check() ? route('front.shop.account') : route('front.shop.login') }}">{{ __('front.shop.account') }}</a>
    <a href="{{ route('front.shop.help') }}">{{ __('front.shop.help') }}</a>
</aside>
@endsection
