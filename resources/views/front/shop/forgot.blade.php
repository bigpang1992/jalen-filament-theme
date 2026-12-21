@extends('front.layouts.app')

@php
    $title = __('front.shop.forgot');
    $description = __('front.shop.forgot');
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-auth">
    <div class="jf-mall-auth__card">
        <p class="jf-mall-auth__kicker">{{ $siteName }}</p>
        <h1>{{ __('front.shop.forgot') }}</h1>
        <p class="jf-mall-auth__lead">{{ __('front.shop.forgot_lead') }}</p>
        <form method="post" action="{{ route('front.shop.forgot.submit') }}" class="jf-mall-form jf-mall-form--wide">
            @csrf
            <label>{{ __('front.cms.email') }}<input type="email" name="email" value="{{ old('email') }}" required></label>
            <label>{{ __('front.cms.phone') }}<input type="text" name="phone" value="{{ old('phone') }}" required maxlength="40"></label>
            <label>{{ __('front.shop.password') }}<input type="password" name="password" required minlength="6"></label>
            <label>{{ __('front.shop.password_confirm') }}<input type="password" name="password_confirmation" required minlength="6"></label>
            <button class="jf-mall-btn" type="submit">{{ __('front.shop.reset_password') }}</button>
        </form>
        <p class="jf-mall-auth__links">
            <a href="{{ route('front.shop.login') }}">{{ __('front.shop.login') }}</a>
        </p>
    </div>
</section>
@endsection
