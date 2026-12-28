@extends('front.mobile.layouts.app')

@php
    use App\Support\ShopCatalog;
    use App\Support\ShopPlaceholder;

    $title = __('front.shop.brands');
    $description = __('front.shop.brands');
@endphp

@section('content')
<x-m::page :title="$title">
    @if ($groups->isNotEmpty())
        <x-m::chips :label="__('front.shop.brands')" class="jf-m-shop-letters">
            @foreach ($groups as $letter => $items)
                <a href="#brand-{{ $letter === '#' ? 'other' : $letter }}">{{ $letter }}</a>
            @endforeach
        </x-m::chips>
        @foreach ($groups as $letter => $items)
            <x-m::section class="jf-m-shop-anchor" id="brand-{{ $letter === '#' ? 'other' : $letter }}" :title="$letter">
                <div class="jf-m-list">
                    @foreach ($items as $brand)
                        <x-m::list-item class="jf-m-shop-brand" :href="route('front.shop.brand', ['slug' => $brand->slug])" :title="ShopCatalog::brandName($brand->slug, $brand->name)" :image="ShopPlaceholder::brand($brand->slug)" />
                    @endforeach
                </div>
            </x-m::section>
        @endforeach
    @else
        <x-m::empty :message="__('front.shop.empty')" />
    @endif
</x-m::page>
@endsection
