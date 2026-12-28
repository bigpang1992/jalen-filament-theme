@extends('front.mobile.layouts.app')

@php
    use App\Support\ShopCatalog;
@endphp

@section('content')
<x-m::page :title="$title" class="jf-m-shop-listing">
    @include('front.mobile.shop.browse.search')

    @if ($category && filled($category->description) && $category->description !== $category->name)
        <x-m::rich-text class="jf-m-shop-intro" :html="ShopCatalog::display($category->description)" />
    @endif

    @if ($subs->isNotEmpty())
        <x-m::chips :label="__('front.cms.category')">
            @foreach ($subs as $child)
                <a class="{{ $category->id === $child->id ? 'is-active' : '' }}" href="{{ route('front.cms.products', $listQuery(['category' => $child->slug])) }}">{{ ShopCatalog::categoryName($child->slug, $child->name) }}</a>
            @endforeach
        </x-m::chips>
    @endif

    <div class="jf-m-shop-toolbar">
        <x-m::chips :label="__('front.shop.sort')" class="jf-m-shop-sort">
            @foreach ($sortOptions as $option)
                <a class="{{ $option['active'] ? 'is-active' : '' }}" href="{{ $option['url'] }}" @if ($option['active']) aria-current="true" @endif>{{ $option['label'] }}</a>
            @endforeach
        </x-m::chips>
        <x-m::sheet class="jf-m-shop-filter" :label="$activeFilters > 0 ? __('front_mobile_shop.filter_count', ['count' => $activeFilters]) : __('front_mobile_shop.filter')">
            @include('front.mobile.shop.browse.filters')
        </x-m::sheet>
    </div>

    @include('front.mobile.shop.browse.products', ['gridItems' => $products->getCollection()])
    {{ $products->links('front.mobile.pagination') }}
</x-m::page>
@endsection
