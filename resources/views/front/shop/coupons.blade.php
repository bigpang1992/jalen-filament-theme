@extends('front.layouts.app')

@php
    $title = __('front.shop.coupons');
    $description = __('front.shop.coupons');
    $ownedIds = \App\Models\Shop\ShopCouponUsage::query()->where('customer_id', $owned)->pluck('coupon_id');
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-page">
    <h1>{{ __('front.shop.coupons') }}</h1>
    @foreach ($coupons as $coupon)
        <article class="jf-mall-order">
            <h2>{{ $coupon->name }}</h2>
            <p>{{ $coupon->code }} · {{ $coupon->type === 'percent' ? $coupon->value.'%' : '¥'.$coupon->value }} · {{ __('front.shop.subtotal') }} ≥ ¥{{ number_format((float) $coupon->min_amount, 2) }}</p>
            @if ($ownedIds->contains($coupon->id))
                <p>{{ __('front.shop.coupon_owned') }}</p>
            @else
                <form method="post" action="{{ route('front.shop.coupons.claim') }}">
                    @csrf
                    <input type="hidden" name="code" value="{{ $coupon->code }}">
                    <button class="jf-mall-btn" type="submit">{{ __('front.shop.claim') }}</button>
                </form>
            @endif
        </article>
    @endforeach
</section>
@endsection
