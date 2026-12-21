@extends('front.layouts.app')

@php
    $title = __('front.shop.checkout_success');
    $description = __('front.shop.order_ok');
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-page">
    <ol class="jf-mall-steps">
        <li>{{ __('front.shop.cart') }}</li>
        <li>{{ __('front.shop.checkout') }}</li>
        <li class="is-current">{{ __('front.shop.checkout_success') }}</li>
    </ol>
    <div class="jf-mall-pagehead">
        <h1>{{ __('front.shop.checkout_success') }}</h1>
        <a href="{{ route('front.shop.order', ['number' => $order->number]) }}">{{ __('front.shop.order_no') }}</a>
    </div>
    <p>{{ __('front.shop.order_ok') }}</p>
    @include('front.shop.partials-order', ['order' => $order, 'rmaReasons' => collect()])
</section>
@endsection
