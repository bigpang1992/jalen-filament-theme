@extends('front.mobile.layouts.app')

@php
    use App\Support\ShopCatalog;
    use App\Support\ShopMember;
    use App\Support\ShopPlaceholder;

    $more = __('front.cms.more');
    $shortcuts = [
        ['cart', __('front.shop.cart'), route('front.shop.cart')],
        ['tag', __('front.shop.coupons'), route('front.shop.coupon_center')],
        ['order', __('front.shop.orders'), route('front.shop.orders')],
        ['heart', __('front.shop.favorites'), ShopMember::check() ? route('front.shop.favorites') : route('front.shop.login')],
        ['info', __('front.shop.help'), route('front.shop.help')],
    ];
@endphp

@section('content')
<x-m::page class="jf-m-shop-home">
    <section class="jf-m-shop-hero">
        <img src="{{ $banner?->imageUrl() ?: ShopPlaceholder::hero() }}" alt="" fetchpriority="high" decoding="async" width="720" height="450">
        <div class="jf-m-shop-hero__copy">
            <h1>{{ $banner?->title ? ShopCatalog::display($banner->title) : __('front.shop.hero_title') }}</h1>
            <p>{{ __('front.shop.home_lead') }}</p>
            <x-m::button variant="primary" size="sm" :href="ShopCatalog::frontUrl($banner?->url)">{{ __('front.shop.shop_now') }}</x-m::button>
        </div>
    </section>

    <nav class="jf-m-shop-shortcuts" aria-label="{{ __('front_mobile_shop.shortcuts') }}">
        @foreach ($shortcuts as [$icon, $label, $url])
            <a href="{{ $url }}"><span class="jf-m-shop-shortcuts__icon"><x-m::icon :name="$icon" /></span><span>{{ $label }}</span></a>
        @endforeach
    </nav>

    @if ($categories->isNotEmpty())
        <x-m::section :title="__('front.shop.collections')" :lead="__('front.shop.home_lead')">
            <div class="jf-m-shop-cats">
                @foreach ($categories as $category)
                    <a href="{{ route('front.cms.products', ['category' => $category->slug]) }}">
                        <img src="{{ ShopPlaceholder::category($category->slug) }}" alt="" loading="lazy" decoding="async" width="96" height="96">
                        <span>{{ ShopCatalog::categoryName($category->slug, $category->name) }}</span>
                    </a>
                @endforeach
            </div>
        </x-m::section>
    @endif

    @if ($banners->count() > 1)
        <x-m::carousel class="jf-m-shop-banners" :label="__('front_mobile_shop.banners')">
            @foreach ($banners as $item)
                <a class="jf-m-shop-banner" href="{{ ShopCatalog::frontUrl($item->url) }}">
                    <img src="{{ $item->imageUrl() }}" alt="{{ ShopCatalog::display($item->title) }}" loading="lazy" decoding="async" width="640" height="320">
                    <span>{{ ShopCatalog::display($item->title) }}</span>
                </a>
            @endforeach
        </x-m::carousel>
    @endif

    @if ($seckills->isNotEmpty())
        <x-m::section class="jf-m-shop-promo" :title="__('front.shop.seckill')" :more="route('front.shop.seckills')" :moreLabel="$more">
            <x-m::carousel class="jf-m-carousel--half jf-m-shop-rail" :label="__('front.shop.seckill')">
                @foreach ($seckills as $seckill)
                    @if ($seckill->product)
                        @include('front.mobile.shop.partials-card', ['product' => $seckill->product, 'price' => $seckill->price])
                    @endif
                @endforeach
            </x-m::carousel>
        </x-m::section>
    @endif

    @if ($groups->isNotEmpty())
        <x-m::section :title="__('front.shop.group')" :more="route('front.shop.groups')" :moreLabel="$more">
            @include('front.mobile.shop.browse.products', ['gridItems' => $groups, 'gridRail' => true, 'gridGroup' => true, 'gridLabel' => __('front.shop.group')])
        </x-m::section>
    @endif

    @foreach ([
        ['hot', __('front.shop.hot'), $hot],
        ['new', __('front.shop.newest'), $newest],
        ['pick', __('front.shop.pick'), $featured],
    ] as [$sortKey, $floorTitle, $floorItems])
        <x-m::section :title="$floorTitle" :more="route('front.cms.products', ['sort' => $sortKey])" :moreLabel="$more">
            @include('front.mobile.shop.browse.products', ['gridItems' => $floorItems, 'gridRail' => $sortKey !== 'pick', 'gridLabel' => $floorTitle])
        </x-m::section>
    @endforeach

    @foreach ($floors as $floor)
        @php $floorTitle = ShopCatalog::categoryName($floor['category']->slug, $floor['category']->name); @endphp
        <x-m::section :title="$floorTitle" :more="route('front.cms.products', ['category' => $floor['category']->slug])" :moreLabel="$more">
            @include('front.mobile.shop.browse.products', ['gridItems' => $floor['products'], 'gridRail' => true, 'gridLabel' => $floorTitle])
        </x-m::section>
    @endforeach

    @if (($brands ?? collect())->isNotEmpty())
        <x-m::section :title="__('front.shop.recommended_brands')" :more="route('front.shop.brands')" :moreLabel="$more">
            <x-m::chips :label="__('front.shop.recommended_brands')" wrap>
                @foreach ($brands as $item)
                    <a href="{{ route('front.shop.brand', ['slug' => $item->slug]) }}">{{ ShopCatalog::brandName($item->slug, $item->name) }}</a>
                @endforeach
            </x-m::chips>
        </x-m::section>
    @endif

    @if ($news->isNotEmpty())
        <x-m::section :title="__('front.shop.news')" :more="route('front.cms.news')" :moreLabel="$more">
            <div class="jf-m-list">
                @foreach ($news as $article)
                    @include('front.mobile.shop.browse.article-item', ['routeName' => 'front.cms.news.show', 'withCover' => false])
                @endforeach
            </div>
        </x-m::section>
    @endif
</x-m::page>
@endsection
