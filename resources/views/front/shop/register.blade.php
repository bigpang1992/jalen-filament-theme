@extends('front.layouts.app')

@php
    $title = __('front.shop.register');
    $description = __('front.shop.register');
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-page">
    <h1>{{ __('front.shop.register') }}</h1>
    <form method="post" action="{{ route('front.shop.register.submit') }}" class="jf-mall-form">
        @csrf
        <label>{{ __('front.cms.name') }}<input type="text" name="name" value="{{ old('name') }}" required maxlength="80"></label>
        <label>{{ __('front.cms.email') }}<input type="email" name="email" value="{{ old('email') }}" required></label>
        <label>{{ __('front.cms.phone') }}<input type="text" name="phone" value="{{ old('phone') }}" required maxlength="40"></label>
        <label>{{ __('front.shop.password') }}<input type="password" name="password" required minlength="6"></label>
        <label>{{ __('front.shop.invite_code') }}<input type="text" name="invite_code" value="{{ old('invite_code', request('invite')) }}" maxlength="16"></label>
        <button class="jf-mall-btn" type="submit">{{ __('front.shop.register') }}</button>
    </form>
    <p><a href="{{ route('front.shop.login') }}">{{ __('front.shop.login') }}</a></p>
</section>
@endsection
