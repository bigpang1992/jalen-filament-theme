@extends('front.layouts.app')

@php
    $title = __('front.shop.favorites');
    $description = __('front.shop.favorites');
@endphp

@section('content')
@include('front.shop.partials-flash')
<div class="jf-container jf-mall-account">
    @include('front.shop.partials-account-nav')
    <section class="jf-mall-page">
        <div class="jf-mall-pagehead">
            <h1>{{ __('front.shop.favorites') }}</h1>
        </div>
        <div class="jf-mall-grid">
            @forelse ($favorites as $favorite)
                @if ($favorite->product)
                    @include('front.shop.partials-card', ['product' => $favorite->product])
                @endif
            @empty
                <div class="jf-mall-empty">
                    <p>{{ __('front.shop.favorites_empty') }}</p>
                    <a class="jf-mall-btn" href="{{ route('front.cms.products') }}">{{ __('front.shop.shop_now') }}</a>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
