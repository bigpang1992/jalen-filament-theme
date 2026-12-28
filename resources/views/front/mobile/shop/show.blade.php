@extends('front.mobile.layouts.app')

@php
    use App\Support\AppModules;
    use App\Support\ShopCatalog;

    $mobileTitle = $name;
    $mobileBack = $category ? route('front.cms.products', ['category' => $category->slug]) : route('front.cms.products');
    $groupable = $product->group_enabled && ! $productKind->isDigital();
@endphp

@section('content')
@include('front.mobile.shop.browse.gallery')

<x-m::page class="jf-m-shop-detail">
    <x-m::card as="section" class="jf-m-shop-summary">
        @if ($seckill)
            <x-m::badge tone="err">{{ __('front.shop.seckill') }} · {{ __('front.shop.seckill_price') }}</x-m::badge>
        @endif
        <p class="jf-m-shop-summary__price"><x-m::price class="jf-m-price--lg" :value="$displayPrice" :old="$product->old_price" /></p>
        @if ($product->member_price)
            <x-m::badge tone="warn">{{ __('front.shop.member_price') }} @money($product->member_price)</x-m::badge>
        @endif
        @if ($category)
            <p class="jf-m-kicker"><a class="jf-m-shop-tap" href="{{ route('front.cms.products', ['category' => $category->slug]) }}">{{ ShopCatalog::categoryName($category->slug, $category->name) }}</a></p>
        @endif
        <h1>{{ $name }}</h1>
        @if (filled($excerpt))
            <p class="jf-m-lead">{{ $excerpt }}</p>
        @endif
        @if ($productKind->isDigital())
            <p class="jf-m-row"><x-m::badge>{{ __('front.forum.kind_'.$productKind->value) }}</x-m::badge><span class="jf-m-muted">{{ __('front.forum.digital_delivery') }}</span></p>
        @endif
        <dl class="jf-m-kv jf-m-shop-meta">
            <div><dt>{{ __('front.shop.stock') }}</dt><dd>{{ (int) $displayStock }}</dd></div>
            <div><dt>{{ __('front.shop.sold') }}</dt><dd>{{ (int) $product->sales_count }}</dd></div>
            @if ($product->brand)
                <div><dt>{{ __('front.shop.brand') }}</dt><dd><a class="jf-m-link" href="{{ route('front.shop.brand', ['slug' => $product->brand->slug]) }}">{{ ShopCatalog::brandName($product->brand->slug, $product->brand->name) }}</a></dd></div>
            @endif
            @if ($product->sku)
                <div><dt>SKU</dt><dd><bdi>{{ $product->sku }}</bdi></dd></div>
            @endif
        </dl>
    </x-m::card>

    @if (($coupons ?? collect())->isNotEmpty())
        <a class="jf-m-shop-couponbar" href="{{ route('front.shop.coupon_center') }}">
            <span class="jf-m-shop-couponbar__label">{{ __('front.shop.coupon_center') }}</span>
            <span class="jf-m-shop-couponbar__tags">
                @foreach ($coupons as $coupon)
                    <x-m::badge>{{ ShopCatalog::display($coupon->name) }}</x-m::badge>
                @endforeach
            </span>
            <span class="jf-m-link">{{ __('front.shop.claim_coupon') }}</span>
        </a>
    @endif

    @include('front.mobile.shop.browse.buy')

    @if ($groupable)
        <x-m::card as="section" class="jf-m-shop-groupbar">
            <div>
                <strong>{{ __('front.shop.group') }}</strong>
                <p class="jf-m-muted">{{ (int) $product->group_size }} {{ __('front.shop.group_people') }} · @money($product->group_price ?: $product->price)</p>
            </div>
            @unless ($seckill)
                <x-m::button form="jf-mall-buy-form" variant="soft" name="start_group" value="1">{{ __('front.shop.start_group') }}</x-m::button>
            @endunless
        </x-m::card>
    @endif

    @if ($openGroups->isNotEmpty())
        <x-m::section :title="__('front.shop.open_groups')">
            <div class="jf-m-list">
                @foreach ($openGroups as $group)
                    <x-m::list-item :href="route('front.shop.group', ['number' => $group->number])" :title="$group->number" :meta="__('front.shop.group_progress').': '.($groupCounts[$group->id] ?? 0).'/'.$group->need_size" />
                @endforeach
            </div>
        </x-m::section>
    @endif

    @include('front.mobile.shop.browse.details')

    @if (AppModules::hasForum())
        @include('front.mobile.forum.shop.discussions')
    @endif

    @if (($recent ?? collect())->isNotEmpty())
        <x-m::section :title="__('front.shop.history')">
            @include('front.mobile.shop.browse.products', ['gridItems' => $recent, 'gridRail' => true, 'gridLabel' => __('front.shop.history')])
        </x-m::section>
    @endif
    @if ($related->isNotEmpty())
        <x-m::section :title="__('front.shop.related')">
            @include('front.mobile.shop.browse.products', ['gridItems' => $related])
        </x-m::section>
    @endif
</x-m::page>
@endsection

@section('mobile_actions')
    <form method="post" action="{{ route('front.shop.favorite') }}" class="jf-m-shop-fav">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <button type="submit" class="jf-m-shop-fav__btn{{ $favorited ? ' is-active' : '' }}" aria-pressed="{{ $favorited ? 'true' : 'false' }}">
            <x-m::icon name="heart" />
            <span>{{ $favorited ? __('front.shop.unfavorite') : __('front.shop.favorite') }}</span>
        </button>
    </form>
    <x-m::button form="jf-mall-buy-form" :variant="$seckill ? 'primary' : 'soft'">{{ $seckill ? __('front.shop.seckill_buy') : __('front.shop.add_cart') }}</x-m::button>
    @unless ($seckill)
        <x-m::button form="jf-mall-buy-form" variant="primary" name="buy_now" value="1">{{ __('front.shop.buy_now') }}</x-m::button>
    @endunless
@endsection
