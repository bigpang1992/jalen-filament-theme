@extends('front.layouts.app')

@php
    $brandName = \App\Support\ShopCatalog::brandName($brand->slug, $brand->name);
    $title = app()->getLocale() === 'zh_CN' ? ($brand->seo_title ?: $brandName) : $brandName;
    $description = app()->getLocale() === 'zh_CN' ? ($brand->seo_description ?: strip_tags((string) $brand->description)) : \App\Support\ShopCatalog::brandDescription($brand->description);
@endphp

@section('content')
<section class="jf-container jf-mall-page">
    <div class="jf-mall-pagehead">
        <h1>{{ $brandName }}</h1>
        <a href="{{ route('front.shop.brands') }}">{{ __('front.shop.brands') }}</a>
    </div>
    @if ($logo = \App\Support\ShopPlaceholder::brand($brand->slug))
        <img class="jf-mall-article-cover" src="{{ $logo }}" alt="" loading="lazy" decoding="async">
    @endif
    @if (filled($brand->description))
        <div class="jf-mall-body">{!! \App\Support\ShopCatalog::brandDescription($brand->description) !!}</div>
    @endif
    <div class="jf-mall-grid">
        @forelse ($products as $product)
            @include('front.shop.partials-card', ['product' => $product])
        @empty
            <div class="jf-mall-empty"><p>{{ __('front.shop.empty') }}</p></div>
        @endforelse
    </div>
    <div class="jf-site-pager">{{ $products->links() }}</div>
</section>
@endsection
