@extends('front.layouts.app')

@php
    $title = __('front.shop.reset_new_password');
    $description = __('front.shop.reset_email_lead');
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-auth">
    <div class="jf-mall-auth__card">
        <p class="jf-mall-auth__kicker">{{ $siteName }}</p>
        <h1>{{ __('front.shop.reset_new_password') }}</h1>
        <form method="post" action="{{ route('front.shop.reset.submit', ['token' => $token]) }}" class="jf-mall-form jf-mall-form--wide">
            @csrf
            <label>{{ __('front.cms.email') }}<input type="email" name="email" value="{{ old('email', $email) }}" required></label>
            <label>{{ __('front.shop.password') }}<input type="password" name="password" required minlength="6"></label>
            <label>{{ __('front.shop.password_confirm') }}<input type="password" name="password_confirmation" required minlength="6"></label>
            <button class="jf-mall-btn" type="submit">{{ __('front.shop.reset_password') }}</button>
        </form>
    </div>
</section>
@endsection
