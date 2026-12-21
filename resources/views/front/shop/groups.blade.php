@extends('front.layouts.app')

@php
    $title = __('front.shop.group');
    $description = __('front.shop.group');
@endphp

@section('content')
<section class="jf-container jf-mall-page">
    <div class="jf-mall-pagehead">
        <h1>{{ __('front.shop.group') }}</h1>
    </div>
    <div class="jf-mall-grid">
        @forelse ($products as $product)
            @include('front.shop.partials-card', ['product' => $product, 'price' => $product->group_price ?: $product->price])
        @empty
            <div class="jf-mall-empty">
                <p>{{ __('front.shop.empty') }}</p>
            </div>
        @endforelse
    </div>
    <div class="jf-site-pager">{{ $products->links() }}</div>
</section>
@endsection
