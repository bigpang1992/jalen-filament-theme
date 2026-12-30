@extends('front.mobile.layouts.account')

@section('account')
@forelse ($coupons as $coupon)
    @php $couponOwned = $ownedIds->contains($coupon->id); @endphp
    <article @class(['jf-m-account-coupon', 'is-owned' => $couponOwned])>
        <div class="jf-m-account-coupon__value" dir="ltr">{{ $coupon->type === 'percent' ? $coupon->value.'%' : \App\Support\ShopMoney::symbol().$coupon->value }}</div>
        <div class="jf-m-account-coupon__body">
            <h2>{{ \App\Support\ShopCatalog::display($coupon->name) }}</h2>
            <p class="jf-m-muted"><bdi>{{ $coupon->code }}</bdi> · {{ __('front.shop.subtotal') }} ≥ @money($coupon->min_amount)</p>
            @if ($couponOwned)
                <x-m::badge tone="ok">{{ __('front.shop.coupon_owned') }}</x-m::badge>
            @else
                <form method="post" action="{{ route('front.shop.coupons.claim') }}">
                    @csrf
                    <input type="hidden" name="code" value="{{ $coupon->code }}">
                    <x-m::button variant="primary" size="sm">{{ __('front.shop.claim') }}</x-m::button>
                </form>
            @endif
        </div>
    </article>
@empty
    <x-m::empty :message="__('front.shop.empty')" />
@endforelse
@endsection
