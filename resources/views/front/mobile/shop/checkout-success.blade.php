@extends('front.mobile.layouts.app')

@php
    $title = __('front.shop.checkout_success');
    $description = __('front.shop.order_ok');
@endphp

@section('content')
<x-m::page :title="$title" :lead="$description" class="jf-m-shop-success">
    @include('front.mobile.shop.browse.steps', ['step' => 2, 'stepLast' => __('front.shop.checkout_success')])
    <a class="jf-m-shop-successlink" href="{{ route('front.shop.order', ['number' => $order->number]) }}">
        <span class="jf-m-shop-successlink__icon"><x-m::icon name="check" /></span>
        <span>{{ __('front.shop.order_no') }} <bdi>{{ $order->number }}</bdi></span>
        <x-m::icon name="next" size="18" />
    </a>
    @include('front.mobile.shop.partials-order', ['order' => $order, 'rmaReasons' => collect()])
</x-m::page>
@endsection
