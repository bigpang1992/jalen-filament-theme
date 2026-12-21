@extends('front.layouts.app')

@php
    $title = __('front.shop.login');
    $description = __('front.shop.login');
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-auth">
    <div class="jf-mall-auth__card">
        <h1>{{ __('front.shop.login') }}</h1>
        <div class="jf-mall-auth__split">
            <div class="jf-mall-auth__col">
                <p class="jf-mall-auth__kicker">{{ __('front.shop.login') }}</p>
                <p class="jf-mall-auth__lead">{{ __('front.shop.welcome') }}</p>
                <form method="post" action="{{ route('front.shop.login.submit') }}" class="jf-mall-form jf-mall-form--wide">
                    @csrf
                    <label>{{ __('front.cms.email') }}<input type="email" name="email" value="{{ old('email') }}" required></label>
                    <label>{{ __('front.shop.password') }}<input type="password" name="password" required></label>
                    <button class="jf-mall-btn" type="submit">{{ __('front.shop.login') }}</button>
                </form>
                <p class="jf-mall-auth__links">
                    <a href="{{ route('front.shop.forgot') }}">{{ __('front.shop.forgot') }}</a>
                </p>
            </div>
            <div class="jf-mall-auth__col">
                <p class="jf-mall-auth__kicker">{{ __('front.shop.register') }}</p>
                <p class="jf-mall-auth__lead">{{ __('front.shop.home_lead') }}</p>
                <p class="jf-mall-auth__links">
                    <a class="jf-mall-btn" href="{{ route('front.shop.register') }}">{{ __('front.shop.register') }}</a>
                </p>
            </div>
        </div>
    </div>
</section>
@endsection
