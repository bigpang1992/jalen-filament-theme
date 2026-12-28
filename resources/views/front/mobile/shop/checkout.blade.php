@extends('front.mobile.layouts.app')

@php
    use App\Support\ShopCatalog;

    $mobileBack = route('front.shop.cart');
@endphp

@section('content')
<x-m::page :title="$title" class="jf-m-shop-checkout" data-jf-checkout>
    @include('front.mobile.shop.browse.steps', ['step' => 1])

    <section class="jf-mall-block">
        <h2>{{ __('front.shop.goods') }}</h2>
        <ul class="jf-m-shop-lines">
            @foreach ($lines as $line)
                <li class="jf-m-shop-goods">
                    <img src="{{ \App\Support\ShopPlaceholder::product($line['product']) }}" alt="" loading="lazy" decoding="async" width="64" height="64">
                    <div class="jf-m-shop-goods__body">
                        <strong class="jf-m-shop-goods__name">{{ ShopCatalog::productName($line['product']->slug, $line['product']->name) }}</strong>
                        @if ($line['specs_label'])
                            <p class="jf-m-muted">{{ ShopCatalog::display($line['specs_label']) }}</p>
                        @endif
                        <p class="jf-m-muted"><bdi dir="ltr">× {{ $line['qty'] }}</bdi></p>
                    </div>
                    <x-m::price :value="$line['line']" />
                </li>
            @endforeach
        </ul>
    </section>

    @include('front.mobile.shop.browse.checkout-options')
    @include('front.mobile.shop.browse.checkout-form')

    <section class="jf-mall-block">
        <h2>{{ __('front.shop.payable') }}</h2>
        <dl class="jf-m-kv">
            <div><dt>{{ __('front.shop.subtotal') }}</dt><dd>@money($quote['subtotal'])</dd></div>
            <div><dt>{{ __('front.shop.coupon') }}</dt><dd><bdi dir="ltr">-@money($quote['coupon'])</bdi></dd></div>
            <div><dt>{{ __('front.shop.points') }}</dt><dd><bdi dir="ltr">-@money($quote['points'])</bdi></dd></div>
            @if ($forumCredits !== null)
                <div><dt>{{ __('front.forum.credits') }}</dt><dd><bdi dir="ltr">-@money($quote['forum_credits'])</bdi></dd></div>
            @endif
            @if (($quote['tax'] ?? 0) > 0)
                <div><dt>{{ __('front.shop.tax') }}</dt><dd>@money($quote['tax'])</dd></div>
            @endif
            <div><dt>{{ __('front.shop.shipping') }}</dt><dd>@money($quote['shipping'])</dd></div>
            <div class="jf-m-shop-total"><dt>{{ __('front.shop.payable') }}</dt><dd>@money($quote['payable'])</dd></div>
        </dl>
    </section>
</x-m::page>
@endsection

@section('mobile_actions')
    <div class="jf-m-actionbar__info">{{ __('front.shop.payable') }}<strong>@money($quote['payable'])</strong></div>
    <x-m::button form="jf-mall-place" variant="primary">{{ __('front.shop.place_order') }}</x-m::button>
@endsection
