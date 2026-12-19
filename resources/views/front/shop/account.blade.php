@extends('front.layouts.app')

@php
    $title = __('front.shop.account');
    $description = __('front.shop.account');
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-page">
    <h1>{{ __('front.shop.account') }}</h1>
    <p>{{ __('front.shop.welcome_member') }} {{ $member->name }}</p>
    <p>{{ __('front.shop.points') }}：{{ (int) $member->points }}</p>
    <p>{{ __('front.shop.invite_code') }}：{{ $member->invite_code }}</p>
    <p>{{ __('front.shop.invite') }}：{{ route('front.shop.register', ['invite' => $member->invite_code]) }}</p>
    <nav class="jf-mall-account-nav">
        <a href="{{ route('front.shop.orders') }}">{{ __('front.shop.orders') }}</a>
        <a href="{{ route('front.shop.addresses') }}">{{ __('front.shop.addresses') }}</a>
        <a href="{{ route('front.shop.favorites') }}">{{ __('front.shop.favorites') }}</a>
        <a href="{{ route('front.shop.points') }}">{{ __('front.shop.points') }}</a>
        <a href="{{ route('front.shop.coupons') }}">{{ __('front.shop.coupons') }}</a>
    </nav>
    <h2>{{ __('front.shop.my_orders') }}</h2>
    @forelse ($orders as $order)
        <p>
            <a href="{{ route('front.shop.order', ['number' => $order->number]) }}">{{ $order->number }}</a>
            · {{ $order->status?->getLabel() }}
            · ¥{{ number_format((float) $order->total_price, 2) }}
        </p>
    @empty
        <p>{{ __('front.shop.order_missing') }}</p>
    @endforelse
    <form method="post" action="{{ route('front.shop.logout') }}">
        @csrf
        <button type="submit">{{ __('front.shop.logout') }}</button>
    </form>
</section>
@endsection
