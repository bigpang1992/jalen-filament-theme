@extends('front.layouts.app')

@php
    $title = $category
        ? \App\Support\ShopCatalog::categoryName($category->slug, $category->name)
        : __('front.shop.all_products');
    $description = __('front.shop.home_lead');
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-page">
    <h1>{{ $title }}</h1>
    <nav class="jf-mall-filters" aria-label="{{ __('front.cms.category') }}">
        <a class="{{ $category ? '' : 'is-active' }}" href="{{ route('front.cms.products') }}">{{ __('front.cms.all_categories') }}</a>
        @foreach ($categories as $item)
            <a class="{{ $category && $category->id === $item->id ? 'is-active' : '' }}" href="{{ route('front.cms.products', ['category' => $item->slug]) }}">
                {{ \App\Support\ShopCatalog::categoryName($item->slug, $item->name) }}
            </a>
        @endforeach
    </nav>
    <nav class="jf-mall-sort" aria-label="{{ __('front.shop.sort') }}">
        <a class="{{ ($sort ?? '') === '' ? 'is-active' : '' }}" href="{{ route('front.cms.products', array_filter(['category' => $category?->slug])) }}">{{ __('front.shop.sort_default') }}</a>
        <a class="{{ ($sort ?? '') === 'new' ? 'is-active' : '' }}" href="{{ route('front.cms.products', array_filter(['category' => $category?->slug, 'sort' => 'new'])) }}">{{ __('front.shop.newest') }}</a>
        <a class="{{ ($sort ?? '') === 'price_asc' ? 'is-active' : '' }}" href="{{ route('front.cms.products', array_filter(['category' => $category?->slug, 'sort' => 'price_asc'])) }}">{{ __('front.shop.sort_price_asc') }}</a>
        <a class="{{ ($sort ?? '') === 'price_desc' ? 'is-active' : '' }}" href="{{ route('front.cms.products', array_filter(['category' => $category?->slug, 'sort' => 'price_desc'])) }}">{{ __('front.shop.sort_price_desc') }}</a>
    </nav>
    <div class="jf-mall-grid">
        @forelse ($products as $product)
            @include('front.shop.partials-card', ['product' => $product])
        @empty
            <p>{{ __('front.shop.empty') }}</p>
        @endforelse
    </div>
    <div class="jf-site-pager">{{ $products->links() }}</div>
</section>
@endsection
