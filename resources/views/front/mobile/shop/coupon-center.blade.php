@extends('front.mobile.layouts.app')

@section('content')
<x-m::page :title="$title">
    @forelse ($coupons as $coupon)
        <x-m::card class="jf-m-card--flush jf-m-shop-coupon">
            <div class="jf-m-shop-coupon__value"><bdi>{{ $coupon->type === 'percent' ? $coupon->value.'%' : \App\Support\ShopMoney::symbol().$coupon->value }}</bdi></div>
            <div class="jf-m-shop-coupon__body">
                <h2>{{ \App\Support\ShopCatalog::display($coupon->name) }}</h2>
                <p class="jf-m-muted"><bdi>{{ $coupon->code }}</bdi> · {{ __('front.shop.subtotal') }} ≥ @money($coupon->min_amount)</p>
                @if ($coupon->ends_at)
                    <p class="jf-m-muted">{{ __('front.shop.coupon_until') }} <bdi dir="ltr">{{ $coupon->ends_at->format('Y-m-d') }}</bdi></p>
                @endif
                <div class="jf-m-shop-coupon__act">
                    @if (! $memberId)
                        <x-m::button variant="primary" size="sm" :href="route('front.shop.login')">{{ __('front.shop.login') }}</x-m::button>
                    @elseif ($ownedIds->contains($coupon->id))
                        <x-m::badge tone="ok">{{ __('front.shop.coupon_owned') }}</x-m::badge>
                    @else
                        <form method="post" action="{{ route('front.shop.coupons.claim') }}">
                            @csrf
                            <input type="hidden" name="code" value="{{ $coupon->code }}">
                            <x-m::button variant="primary" size="sm">{{ __('front.shop.claim') }}</x-m::button>
                        </form>
                    @endif
                </div>
            </div>
        </x-m::card>
    @empty
        <x-m::empty :message="__('front.shop.empty')" />
    @endforelse
</x-m::page>
@endsection
