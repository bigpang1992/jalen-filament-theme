@extends('front.layouts.app')

@php
    $title = __('front.nav.home');
    $description = __('front.shop.home_lead');
    $banner = $banners->first();
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-hero-wrap">
    <div class="jf-mall-hero">
        <img src="{{ $banner?->imageUrl() ?: \App\Support\ShopPlaceholder::hero() }}" alt="" fetchpriority="high" decoding="async">
        <div class="jf-mall-hero__copy">
            <h1>{{ $banner?->title ? \App\Support\ShopCatalog::display($banner->title) : __('front.shop.hero_title') }}</h1>
            <p>{{ __('front.shop.home_lead') }}</p>
            <a class="jf-mall-btn jf-mall-btn--accent" href="{{ \App\Support\ShopCatalog::frontUrl($banner?->url) }}">{{ __('front.shop.shop_now') }}</a>
        </div>
    </div>
</section>

@if ($categories->isNotEmpty())
<section class="jf-container jf-mall-floor">
    <div class="jf-mall-floor__head">
        <h2>{{ __('front.shop.collections') }}</h2>
        <p class="jf-mall-muted">{{ __('front.shop.home_lead') }}</p>
    </div>
    <div class="jf-mall-collections">
        @foreach ($categories as $category)
            <a href="{{ route('front.cms.products', ['category' => $category->slug]) }}">
                <img src="{{ \App\Support\ShopPlaceholder::category($category->slug) }}" alt="" loading="lazy" decoding="async">
                <span>{{ \App\Support\ShopCatalog::categoryName($category->slug, $category->name) }}</span>
            </a>
        @endforeach
    </div>
</section>
@endif

@if ($banners->count() > 1)
<section class="jf-container jf-mall-floor">
    <div class="jf-mall-banners">
        @foreach ($banners as $item)
            <a href="{{ \App\Support\ShopCatalog::frontUrl($item->url) }}">
                <img src="{{ $item->imageUrl() }}" alt="{{ \App\Support\ShopCatalog::display($item->title) }}" loading="lazy" decoding="async">
                <span>{{ \App\Support\ShopCatalog::display($item->title) }}</span>
            </a>
        @endforeach
    </div>
</section>
@endif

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

@if ($groups->isNotEmpty())
<section class="jf-container jf-mall-floor">
    <div class="jf-mall-floor__head">
        <h2>{{ __('front.shop.group') }}</h2>
        <a href="{{ route('front.shop.groups') }}">{{ __('front.cms.more') }} ›</a>
    </div>
    <div class="jf-mall-grid">
        @foreach ($groups as $product)
            @include('front.shop.partials-card', ['product' => $product, 'price' => $product->group_price ?: $product->price])
        @endforeach
    </div>
</section>
@endif

<section class="jf-container jf-mall-floor">
    <div class="jf-mall-floor__head">
        <h2>{{ __('front.shop.hot') }}</h2>
        <a href="{{ route('front.cms.products', ['sort' => 'hot']) }}">{{ __('front.cms.more') }} ›</a>
    </div>
    <div class="jf-mall-grid">
        @foreach ($hot as $product)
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

<section class="jf-container jf-mall-floor">
    <div class="jf-mall-floor__head">
        <h2>{{ __('front.shop.pick') }}</h2>
        <a href="{{ route('front.cms.products', ['sort' => 'pick']) }}">{{ __('front.cms.more') }} ›</a>
    </div>
    <div class="jf-mall-grid">
        @foreach ($featured as $product)
            @include('front.shop.partials-card', ['product' => $product])
        @endforeach
    </div>
</section>

@foreach ($floors as $floor)
<section class="jf-container jf-mall-floor">
    <div class="jf-mall-floor__head">
        <h2>{{ \App\Support\ShopCatalog::categoryName($floor['category']->slug, $floor['category']->name) }}</h2>
        <a href="{{ route('front.cms.products', ['category' => $floor['category']->slug]) }}">{{ __('front.cms.more') }} ›</a>
    </div>
    <div class="jf-mall-grid">
        @foreach ($floor['products'] as $product)
            @include('front.shop.partials-card', ['product' => $product])
        @endforeach
    </div>
</section>
@endforeach

@if (($brands ?? collect())->isNotEmpty())
<section class="jf-container jf-mall-floor">
    <div class="jf-mall-floor__head">
        <h2>{{ __('front.shop.recommended_brands') }}</h2>
        <a href="{{ route('front.shop.brands') }}">{{ __('front.cms.more') }} ›</a>
    </div>
    <div class="jf-mall-brands">
        @foreach ($brands as $item)
            <a href="{{ route('front.shop.brand', ['slug' => $item->slug]) }}">{{ \App\Support\ShopCatalog::brandName($item->slug, $item->name) }}</a>
        @endforeach
    </div>
</section>
@endif

@if ($news->isNotEmpty())
<section class="jf-container jf-mall-floor">
    <div class="jf-mall-floor__head">
        <h2>{{ __('front.shop.news') }}</h2>
        <a href="{{ route('front.cms.news') }}">{{ __('front.cms.more') }} ›</a>
    </div>
    <ul class="jf-mall-news">
        @foreach ($news as $article)
            <li>
                <a href="{{ route('front.cms.news.show', ['slug' => $article->slug]) }}">{{ \App\Support\ShopCatalog::articleField($article->slug, 'title', $article->title) }}</a>
                @if ($article->excerpt)
                    <p>{{ \App\Support\ShopCatalog::articleField($article->slug, 'excerpt', $article->excerpt) }}</p>
                @endif
            </li>
        @endforeach
    </ul>
</section>
@endif

<aside class="jf-mall-dock" aria-label="{{ __('front.shop.cart') }}">
    <a href="{{ route('front.shop.cart') }}">{{ __('front.shop.cart') }}</a>
    <a href="{{ route('front.shop.coupon_center') }}">{{ __('front.shop.coupons') }}</a>
    <a href="{{ route('front.shop.orders') }}">{{ __('front.shop.orders') }}</a>
    <a href="{{ \App\Support\ShopMember::check() ? route('front.shop.favorites') : route('front.shop.login') }}">{{ __('front.shop.favorites') }}</a>
    <a href="{{ route('front.shop.help') }}">{{ __('front.shop.help') }}</a>
</aside>
@endsection
