@extends('front.mobile.layouts.app')

@php
    $mobileChrome = 'focus';
@endphp

@section('content')
<x-m::page class="jf-m-account-auth" :title="__('front.shop.login')" :lead="__('front.shop.welcome')" :kicker="$siteName">
    <x-m::card as="section">
        <form method="post" action="{{ route('front.shop.login.submit') }}" class="jf-m-form">
            @csrf
            <x-m::field :label="__('front.cms.email')">
                <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" enterkeyhint="next" dir="ltr">
            </x-m::field>
            <x-m::field :label="__('front.shop.password')">
                <input type="password" name="password" required autocomplete="current-password" enterkeyhint="go">
            </x-m::field>
            <x-m::button variant="primary" block>{{ __('front.shop.login') }}</x-m::button>
        </form>
        <p class="jf-m-account-authlinks">
            <a class="jf-m-link" href="{{ route('front.shop.forgot') }}">{{ __('front.shop.forgot') }}</a>
        </p>
        @include('front.mobile.shop.member.social-login')
    </x-m::card>
    <x-m::card as="section" class="jf-m-account-authmore">
        <p class="jf-m-kicker">{{ __('front.shop.register') }}</p>
        <p class="jf-m-lead">{{ __('front.shop.home_lead') }}</p>
        <x-m::button variant="soft" block :href="route('front.shop.register')">{{ __('front.shop.register') }}</x-m::button>
    </x-m::card>
</x-m::page>
@endsection
