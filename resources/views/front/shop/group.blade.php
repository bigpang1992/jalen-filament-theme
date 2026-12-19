@extends('front.layouts.app')

@php
    $title = __('front.shop.group');
    $description = __('front.shop.group');
    $product = $group->product;
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-page">
    <h1>{{ __('front.shop.group') }} {{ $group->number }}</h1>
    @if ($product)
        <p>{{ \App\Support\ShopCatalog::productName($product->slug, $product->name) }}</p>
        <p class="jf-mall-price"><strong>¥{{ number_format((float) $group->price, 2) }}</strong></p>
    @endif
    <p>{{ __('front.shop.group_progress') }}：{{ $group->members->count() }}/{{ $group->need_size }}</p>
    <p>{{ __('front.shop.status') }}：{{ $group->status }}</p>
    @if ($group->isOpen() && $product)
        <form method="post" action="{{ route('front.shop.cart.add') }}" class="jf-mall-buy">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <input type="hidden" name="group_id" value="{{ $group->id }}">
            @if ($group->sku_id)
                <input type="hidden" name="sku_id" value="{{ $group->sku_id }}">
            @endif
            <button class="jf-mall-btn" type="submit">{{ __('front.shop.join_group') }}</button>
        </form>
    @endif
</section>
@endsection
