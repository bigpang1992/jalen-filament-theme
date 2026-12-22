@extends('front.layouts.app')

@php
    $title = __('front.shop.forgot');
    $demoReset = \App\Support\ShopPasswordReset::usesDemoForm();
    $description = $demoReset ? __('front.shop.forgot_lead') : __('front.shop.reset_email_lead');
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-auth">
    <div class="jf-mall-auth__card">
        <p class="jf-mall-auth__kicker">{{ $siteName }}</p>
        <h1>{{ __('front.shop.forgot') }}</h1>
        @if ($demoReset)
            <p class="jf-mall-auth__lead">{{ __('front.shop.reset_demo_notice') }}</p>
            <p class="jf-mall-auth__lead">{{ __('front.shop.forgot_lead') }}</p>
        @else
            <p class="jf-mall-auth__lead">{{ __('front.shop.reset_email_lead') }}</p>
        @endif
        <form method="post" action="{{ route('front.shop.forgot.submit') }}" class="jf-mall-form jf-mall-form--wide">
            @csrf
            <label>{{ __('front.cms.email') }}<input type="email" name="email" value="{{ old('email') }}" required></label>
            @if ($demoReset)
                <label>{{ __('front.cms.phone') }}<input type="text" name="phone" value="{{ old('phone') }}" required maxlength="40"></label>
                <label>{{ __('front.shop.password') }}<input type="password" name="password" required minlength="6"></label>
                <label>{{ __('front.shop.password_confirm') }}<input type="password" name="password_confirmation" required minlength="6"></label>
            @endif
            <button class="jf-mall-btn" type="submit">{{ $demoReset ? __('front.shop.reset_password') : __('front.shop.reset_send') }}</button>
        </form>
        <p class="jf-mall-auth__links">
            <a href="{{ route('front.shop.login') }}">{{ __('front.shop.login') }}</a>
        </p>
    </div>
</section>
@endsection
