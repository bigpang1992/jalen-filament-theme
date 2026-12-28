@extends('front.mobile.layouts.app')

@php
    use App\Support\AppModules;
    use App\Support\Shop\ShopDigital;

    $title = __('front.shop.cart');
    $description = __('front.shop.cart');
    $hasLines = $lines->isNotEmpty();
    $mobileRoot = $hasLines ? false : null;
    $mobileBack = AppModules::hasForum() ? route('front.forum.shop') : route('front.cms.products');
@endphp

@section('content')
<x-m::page :title="$title" class="jf-m-shop-cart">
    @include('front.mobile.shop.browse.steps', ['step' => 0])
    @if (! $hasLines)
        <x-m::empty :message="__('front.shop.cart_empty')">
            <x-m::button variant="primary" :href="route('front.cms.products')">{{ __('front.shop.shop_now') }}</x-m::button>
        </x-m::empty>
    @else
        @if (ShopDigital::cartMode($lines) === ShopDigital::MIXED)
            @include('front.forum.shop.cart-split')
        @endif
        <form method="post" action="{{ route('front.shop.cart.select') }}" id="jf-mall-cart-select" class="jf-m-shop-cartselect">
            @csrf
            <span class="jf-m-muted">{{ __('front.shop.select') }}</span>
            <x-m::button variant="soft" size="sm">{{ __('front.shop.apply_select') }}</x-m::button>
        </form>
        <ul class="jf-m-shop-cartlist">
            @foreach ($lines as $line)
                @include('front.mobile.shop.browse.cart-line')
            @endforeach
        </ul>
        <x-m::card as="section">
            <dl class="jf-m-kv">
                <div><dt>{{ __('front.shop.subtotal') }}</dt><dd>@money($subtotal)</dd></div>
                @if (($tax ?? 0) > 0)
                    <div><dt>{{ __('front.shop.tax') }}</dt><dd>@money($tax)</dd></div>
                @endif
                <div><dt>{{ __('front.shop.shipping') }}</dt><dd>@money($shipping)</dd></div>
                <div class="jf-m-shop-total"><dt>{{ __('front.shop.payable') }}</dt><dd>@money($payable ?? ($subtotal + $shipping))</dd></div>
            </dl>
        </x-m::card>
    @endif
</x-m::page>
@endsection

@if ($hasLines)
    @section('mobile_actions')
        <div class="jf-m-actionbar__info">{{ __('front.shop.payable') }}<strong>@money($payable ?? ($subtotal + $shipping))</strong></div>
        <x-m::button variant="primary" :href="route('front.shop.checkout')" data-jf-m-cart-checkout>{{ __('front.shop.checkout') }}</x-m::button>
    @endsection
@endif
