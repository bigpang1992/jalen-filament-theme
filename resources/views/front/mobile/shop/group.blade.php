@extends('front.mobile.layouts.app')

@php
    $mobileBack = route('front.shop.groups');
    $joined = $group->members->count();
    $need = max(1, (int) $group->need_size);
    $canJoin = $group->isOpen() && $product;
@endphp

@section('content')
<x-m::page :title="__('front.shop.group').' '.$group->number">
    <x-m::card as="section" class="jf-m-shop-groupcard">
        @if ($product)
            <div class="jf-m-shop-goods">
                <img src="{{ \App\Support\ShopPlaceholder::product($product) }}" alt="" fetchpriority="high" decoding="async" width="88" height="88">
                <div class="jf-m-shop-goods__body">
                    <p class="jf-m-shop-goods__name">{{ \App\Support\ShopCatalog::productName($product->slug, $product->name) }}</p>
                    <x-m::price :value="$group->price" />
                </div>
            </div>
        @endif
        <dl class="jf-m-kv">
            <div><dt>{{ __('front.shop.group_progress') }}</dt><dd><bdi dir="ltr">{{ $joined }}/{{ $group->need_size }}</bdi></dd></div>
            <div><dt>{{ __('front.shop.status') }}</dt><dd>{{ $group->status }}</dd></div>
        </dl>
        <progress class="jf-m-shop-progress" value="{{ min($joined, $need) }}" max="{{ $need }}" aria-label="{{ __('front.shop.group_progress') }}"></progress>
        @if ($canJoin)
            <form id="jf-m-shop-join" method="post" action="{{ route('front.shop.cart.add') }}">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="group_id" value="{{ $group->id }}">
                @if ($group->sku_id)
                    <input type="hidden" name="sku_id" value="{{ $group->sku_id }}">
                @endif
            </form>
        @endif
    </x-m::card>
</x-m::page>
@endsection

@if ($canJoin)
    @section('mobile_actions')
        <x-m::button form="jf-m-shop-join" variant="primary">{{ __('front.shop.join_group') }}</x-m::button>
    @endsection
@endif
