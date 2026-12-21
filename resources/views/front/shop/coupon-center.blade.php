@extends('front.layouts.app')

@php
    $title = __('front.shop.coupon_center');
    $description = __('front.shop.coupon_center');
    $ownedIds = $memberId
        ? \App\Models\Shop\ShopCouponUsage::query()->where('customer_id', $memberId)->pluck('coupon_id')
        : collect();
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-page">
    <div class="jf-mall-pagehead">
        <h1>{{ __('front.shop.coupon_center') }}</h1>
    </div>
    @forelse ($coupons as $coupon)
        <article class="jf-mall-coupon">
            <div class="jf-mall-coupon__value">{{ $coupon->type === 'percent' ? $coupon->value.'%' : '¥'.$coupon->value }}</div>
            <div>
                <h2>{{ \App\Support\ShopCatalog::display($coupon->name) }}</h2>
                <p class="jf-mall-muted">{{ $coupon->code }} · {{ __('front.shop.subtotal') }} ≥ ¥{{ number_format((float) $coupon->min_amount, 2) }}</p>
                @if ($coupon->ends_at)
                    <p class="jf-mall-muted">{{ __('front.shop.coupon_until') }} {{ $coupon->ends_at->format('Y-m-d') }}</p>
                @endif
            </div>
            @if (! $memberId)
                <a class="jf-mall-btn" href="{{ route('front.shop.login') }}">{{ __('front.shop.login') }}</a>
            @elseif ($ownedIds->contains($coupon->id))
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
@endsection
