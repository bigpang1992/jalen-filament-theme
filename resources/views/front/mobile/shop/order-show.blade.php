@extends('front.mobile.layouts.app')

@php
    $mobileBack = route('front.shop.orders');
@endphp

@section('content')
<x-m::page class="jf-m-account" :title="__('front.shop.order_ok')">
    @include('front.mobile.shop.partials-order', ['order' => $order, 'rmaReasons' => $rmaReasons ?? collect()])
    <x-m::button block :href="route('front.shop.orders')"><x-m::icon name="order" size="18" />{{ __('front.shop.orders') }}</x-m::button>
</x-m::page>
@endsection
