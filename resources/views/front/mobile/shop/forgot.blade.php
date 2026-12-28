@extends('front.mobile.layouts.app')

@php
    $mobileChrome = 'focus';
    $mobileBack = route('front.shop.login');
@endphp

@section('content')
<x-m::page class="jf-m-account-auth" :title="__('front.shop.forgot')" :lead="$description" :kicker="$siteName">
    @if ($demoReset)
        <p class="jf-m-account-notice" role="note">{{ __('front.shop.reset_demo_notice') }}</p>
    @endif
    <x-m::card as="section">
        <form method="post" action="{{ route('front.shop.forgot.submit') }}" class="jf-m-form">
            @csrf
            <x-m::field :label="__('front.cms.email')">
                <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" enterkeyhint="{{ $demoReset ? 'next' : 'send' }}" dir="ltr">
            </x-m::field>
            @if ($demoReset)
                <x-m::field :label="__('front.cms.phone')">
                    <input type="tel" name="phone" value="{{ old('phone') }}" required maxlength="40" autocomplete="tel" inputmode="tel" enterkeyhint="next" dir="ltr">
                </x-m::field>
                @include('front.mobile.shop.member.new-password')
            @endif
            <x-m::button variant="primary" block>{{ $demoReset ? __('front.shop.reset_password') : __('front.shop.reset_send') }}</x-m::button>
        </form>
        <p class="jf-m-account-authlinks">
            <a class="jf-m-link" href="{{ route('front.shop.login') }}">{{ __('front.shop.login') }}</a>
        </p>
    </x-m::card>
</x-m::page>
@endsection
