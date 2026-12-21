@extends('front.layouts.app')

@php
    $title = __('front.shop.coupons');
    $description = __('front.shop.coupons');
    $ownedIds = \App\Models\Shop\ShopCouponUsage::query()->where('customer_id', $owned)->pluck('coupon_id');
@endphp

@section('content')
@include('front.shop.partials-flash')
<div class="jf-container jf-mall-account">
    @include('front.shop.partials-account-nav')
    <section class="jf-mall-page">
        <div class="jf-mall-pagehead">
            <h1>{{ __('front.shop.coupons') }}</h1>
        </div>
        @forelse ($coupons as $coupon)
            <article class="jf-mall-coupon">
                <div class="jf-mall-coupon__value">{{ $coupon->type === 'percent' ? $coupon->value.'%' : '¥'.$coupon->value }}</div>
                <div>
                    <h2>{{ \App\Support\ShopCatalog::display($coupon->name) }}</h2>
                    <p class="jf-mall-muted">{{ $coupon->code }} · {{ __('front.shop.subtotal') }} ≥ ¥{{ number_format((float) $coupon->min_amount, 2) }}</p>
                </div>
                @if ($ownedIds->contains($coupon->id))
                    <span class="jf-mall-tag">{{ __('front.shop.coupon_owned') }}</span>
                @else
                    <form method="post" action="{{ route('front.shop.coupons.claim') }}">
                        @csrf
                        <input type="hidden" name="code" value="{{ $coupon->code }}">
                        <button class="jf-mall-btn" type="submit">{{ __('front.shop.claim') }}</button>
                    </form>
                @endif
            </article>
        @empty
            <div class="jf-mall-empty">
                <p>{{ __('front.shop.empty') }}</p>
            </div>
        @endforelse
    </section>
</div>
@endsection
