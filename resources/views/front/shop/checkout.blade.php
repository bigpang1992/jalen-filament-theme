@extends('front.layouts.app')

@php
    $title = __('front.shop.checkout');
    $description = __('front.shop.checkout');
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-page jf-mall-checkout">
    <h1>{{ __('front.shop.checkout') }}</h1>
    <ul class="jf-mall-checkout__lines">
        @foreach ($lines as $line)
            <li>
                {{ \App\Support\ShopCatalog::productName($line['product']->slug, $line['product']->name) }}
                @if ($line['specs_label'])
                    （{{ $line['specs_label'] }}）
                @endif
                × {{ $line['qty'] }}
                <span>¥{{ number_format($line['line'], 2) }}</span>
            </li>
        @endforeach
    </ul>
    <form method="get" action="{{ route('front.shop.checkout') }}" class="jf-mall-form">
        <label>{{ __('front.shop.coupon_code') }}<input type="text" name="coupon_code" value="{{ old('coupon_code', session('shop_coupon')) }}" maxlength="40"></label>
        @if ($member)
            <label>{{ __('front.shop.use_points') }}<input type="number" name="points" value="{{ old('points', session('shop_points', 0)) }}" min="0" max="{{ (int) $member->points }}"></label>
            <p>{{ __('front.shop.points_rule') }} · {{ __('front.shop.points') }} {{ (int) $member->points }}</p>
        @endif
        <button type="submit">{{ __('front.shop.apply_discount') }}</button>
    </form>
    <p>{{ __('front.shop.subtotal') }}：¥{{ number_format($quote['subtotal'], 2) }}</p>
    <p>{{ __('front.shop.coupon') }}：-¥{{ number_format($quote['coupon'], 2) }}</p>
    <p>{{ __('front.shop.points') }}：-¥{{ number_format($quote['points'], 2) }}</p>
    <p>{{ __('front.shop.shipping') }}：¥{{ number_format($quote['shipping'], 2) }}</p>
    <p><strong>{{ __('front.shop.payable') }}：¥{{ number_format($quote['payable'], 2) }}</strong></p>
    <form method="post" action="{{ route('front.shop.checkout.place') }}" class="jf-mall-form">
        @csrf
        @if ($addresses->isNotEmpty())
            <label>{{ __('front.shop.addresses') }}
                <select name="address_id">
                    <option value="">{{ __('front.shop.use_new_address') }}</option>
                    @foreach ($addresses as $address)
                        <option value="{{ $address->id }}" @selected($defaultAddress && $defaultAddress->id === $address->id)>
                            {{ $address->name }} {{ $address->phone }} {{ $address->city }} {{ $address->street }}
                        </option>
                    @endforeach
                </select>
            </label>
        @endif
        <label>{{ __('front.cms.name') }}<input type="text" name="name" value="{{ old('name', $defaultAddress?->name ?? $member?->name) }}" maxlength="80"></label>
        <label>{{ __('front.cms.phone') }}<input type="text" name="phone" value="{{ old('phone', $defaultAddress?->phone ?? $member?->phone) }}" maxlength="40"></label>
        @unless ($member)
            <label>{{ __('front.cms.email') }}<input type="email" name="email" value="{{ old('email') }}" required maxlength="120"></label>
        @endunless
        <label>{{ __('front.shop.city') }}<input type="text" name="city" value="{{ old('city', $defaultAddress?->city) }}" maxlength="80"></label>
        <label>{{ __('front.cms.address') }}<input type="text" name="street" value="{{ old('street', $defaultAddress?->street) }}" maxlength="160"></label>
        <label>{{ __('front.shop.notes') }}<textarea name="notes" rows="3" maxlength="400">{{ old('notes') }}</textarea></label>
        <input type="hidden" name="coupon_code" value="{{ $quote['coupon_code'] ?: session('shop_coupon') }}">
        <input type="hidden" name="points" value="{{ $quote['points_used'] }}">
        <fieldset>
            <legend>{{ __('front.shop.pay_method') }}</legend>
            <label><input type="radio" name="payment_method" value="cash_on_delivery" @checked(old('payment_method', 'cash_on_delivery') === 'cash_on_delivery')> {{ __('front.shop.cod') }}</label>
            <label><input type="radio" name="payment_method" value="demo_online" @checked(old('payment_method') === 'demo_online')> {{ __('front.shop.pay_demo') }}</label>
        </fieldset>
        <fieldset>
            <legend>{{ __('front.shop.invoice') }}</legend>
            <label><input type="radio" name="invoice_type" value="none" @checked(old('invoice_type', 'none') === 'none')> {{ __('front.shop.invoice_none') }}</label>
            <label><input type="radio" name="invoice_type" value="personal" @checked(old('invoice_type') === 'personal')> {{ __('front.shop.invoice_personal') }}</label>
            <label><input type="radio" name="invoice_type" value="company" @checked(old('invoice_type') === 'company')> {{ __('front.shop.invoice_company') }}</label>
            <label>{{ __('front.shop.invoice_title') }}<input type="text" name="invoice_title" value="{{ old('invoice_title') }}" maxlength="120"></label>
            <label>{{ __('front.shop.invoice_tax') }}<input type="text" name="invoice_tax_no" value="{{ old('invoice_tax_no') }}" maxlength="40"></label>
        </fieldset>
        <button class="jf-mall-btn" type="submit">{{ __('front.shop.place_order') }}</button>
    </form>
</section>
@endsection
