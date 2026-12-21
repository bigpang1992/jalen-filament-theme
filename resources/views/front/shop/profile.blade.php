@extends('front.layouts.app')

@php
    $title = __('front.shop.profile');
    $description = __('front.shop.profile');
@endphp

@section('content')
@include('front.shop.partials-flash')
<div class="jf-container jf-mall-account">
    @include('front.shop.partials-account-nav')
    <section class="jf-mall-page">
        <div class="jf-mall-pagehead">
            <h1>{{ __('front.shop.profile') }}</h1>
        </div>
        <form method="post" action="{{ route('front.shop.profile.save') }}" class="jf-mall-form">
            @csrf
            <label>{{ __('front.cms.name') }}<input type="text" name="name" value="{{ old('name', $member->name) }}" required maxlength="80"></label>
            <label>{{ __('front.cms.phone') }}<input type="text" name="phone" value="{{ old('phone', $member->phone) }}" required maxlength="40"></label>
            <p>{{ __('front.cms.email') }}: {{ $member->email }}</p>
            <button class="jf-mall-btn" type="submit">{{ __('front.cms.submit') }}</button>
        </form>
        <h2>{{ __('front.shop.change_password') }}</h2>
        <form method="post" action="{{ route('front.shop.password.save') }}" class="jf-mall-form">
            @csrf
            <label>{{ __('front.shop.current_password') }}<input type="password" name="current_password" required></label>
            <label>{{ __('front.shop.password') }}<input type="password" name="password" required minlength="6"></label>
            <label>{{ __('front.shop.password_confirm') }}<input type="password" name="password_confirmation" required minlength="6"></label>
            <button class="jf-mall-btn" type="submit">{{ __('front.shop.change_password') }}</button>
        </form>
    </section>
</div>
@endsection
