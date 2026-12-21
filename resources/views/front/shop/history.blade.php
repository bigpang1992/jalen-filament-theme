@extends('front.layouts.app')

@php
    $title = __('front.shop.history');
    $description = __('front.shop.history');
@endphp

@section('content')
@include('front.shop.partials-flash')
<div class="jf-container jf-mall-account">
    @include('front.shop.partials-account-nav')
    <section class="jf-mall-page">
        <div class="jf-mall-pagehead">
            <h1>{{ __('front.shop.history') }}</h1>
        </div>
        <div class="jf-mall-grid">
            @forelse ($products as $product)
                @include('front.shop.partials-card', ['product' => $product])
            @empty
                <div class="jf-mall-empty">
                    <p>{{ __('front.shop.history_empty') }}</p>
                    <a class="jf-mall-btn" href="{{ route('front.cms.products') }}">{{ __('front.shop.shop_now') }}</a>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
