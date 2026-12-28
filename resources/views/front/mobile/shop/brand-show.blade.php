@extends('front.mobile.layouts.app')

@php
    $mobileTitle = $brandName;
    $mobileBack = route('front.shop.brands');
    $logo = \App\Support\ShopPlaceholder::brand($brand->slug);
@endphp

@section('content')
<x-m::page :title="$brandName">
    <a class="jf-m-link jf-m-shop-backlink" href="{{ route('front.shop.brands') }}"><x-m::icon name="back" size="16" />{{ __('front.shop.brands') }}</a>
    @if ($logo || filled($brand->description))
        <x-m::card as="section" class="jf-m-shop-brandhead">
            @if ($logo)
                <img class="jf-m-shop-brandhead__logo" src="{{ $logo }}" alt="" loading="lazy" decoding="async">
            @endif
            @if (filled($brand->description))
                <x-m::rich-text :html="\App\Support\ShopCatalog::brandDescription($brand->description)" />
            @endif
        </x-m::card>
    @endif
    @include('front.mobile.shop.browse.products', ['gridItems' => $products->getCollection()])
    {{ $products->links('front.mobile.pagination') }}
</x-m::page>
@endsection
