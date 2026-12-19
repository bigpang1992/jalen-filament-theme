@extends('front.layouts.app')

@php
    $title = __('front.shop.login');
    $description = __('front.shop.login');
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-page">
    <h1>{{ __('front.shop.login') }}</h1>
    <form method="post" action="{{ route('front.shop.login.submit') }}" class="jf-mall-form">
        @csrf
        <label>{{ __('front.cms.email') }}<input type="email" name="email" value="{{ old('email') }}" required></label>
        <label>{{ __('front.shop.password') }}<input type="password" name="password" required></label>
        <button class="jf-mall-btn" type="submit">{{ __('front.shop.login') }}</button>
    </form>
    <p><a href="{{ route('front.shop.register') }}">{{ __('front.shop.register') }}</a></p>
</section>
@endsection
