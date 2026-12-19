@extends('front.layouts.app')

@php
    $title = __('front.shop.order_no').' '.$order->number;
    $description = __('front.shop.order_ok');
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-page">
    <h1>{{ __('front.shop.order_ok') }}</h1>
    @include('front.shop.partials-order', ['order' => $order])
    <p><a href="{{ route('front.shop.orders') }}">{{ __('front.shop.orders') }}</a></p>
</section>
@endsection
