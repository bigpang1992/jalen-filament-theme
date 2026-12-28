@extends('front.layouts.app')

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-page">
    <div class="jf-mall-pagehead">
        <h1>{{ __('front.shop.order_ok') }}</h1>
        <a href="{{ route('front.shop.orders') }}">{{ __('front.shop.orders') }}</a>
    </div>
    @include('front.shop.partials-order', ['order' => $order, 'rmaReasons' => $rmaReasons ?? collect()])
</section>
@endsection
