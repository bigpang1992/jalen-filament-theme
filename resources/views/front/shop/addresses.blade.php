@extends('front.layouts.app')

@php
    $title = __('front.shop.addresses');
    $description = __('front.shop.addresses');
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-page">
    <h1>{{ __('front.shop.addresses') }}</h1>
    @foreach ($addresses as $address)
        <article class="jf-mall-order">
            <p>{{ $address->name }} {{ $address->phone }}</p>
            <p>{{ $address->city }} {{ $address->street }}</p>
            @if ($address->is_default)
                <p>{{ __('front.shop.default_address') }}</p>
            @endif
            <form method="post" action="{{ route('front.shop.addresses.delete', ['id' => $address->id]) }}">
                @csrf
                <button type="submit">{{ __('front.shop.delete') }}</button>
            </form>
        </article>
    @endforeach
    <form method="post" action="{{ route('front.shop.addresses.save') }}" class="jf-mall-form">
        @csrf
        <label>{{ __('front.cms.name') }}<input type="text" name="name" required maxlength="80"></label>
        <label>{{ __('front.cms.phone') }}<input type="text" name="phone" required maxlength="40"></label>
        <label>{{ __('front.shop.city') }}<input type="text" name="city" required maxlength="80"></label>
        <label>{{ __('front.cms.address') }}<input type="text" name="street" required maxlength="160"></label>
        <label><input type="checkbox" name="is_default" value="1"> {{ __('front.shop.default_address') }}</label>
        <button class="jf-mall-btn" type="submit">{{ __('front.cms.submit') }}</button>
    </form>
</section>
@endsection
