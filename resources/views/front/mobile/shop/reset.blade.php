@extends('front.mobile.layouts.app')

@php
    $mobileChrome = 'focus';
    $mobileBack = route('front.shop.login');
@endphp

@section('content')
<x-m::page class="jf-m-account-auth" :title="__('front.shop.reset_new_password')" :kicker="$siteName">
    <x-m::card as="section">
        <form method="post" action="{{ route('front.shop.reset.submit', ['token' => $token]) }}" class="jf-m-form">
            @csrf
            <x-m::field :label="__('front.cms.email')">
                <input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" enterkeyhint="next" dir="ltr">
            </x-m::field>
            @include('front.mobile.shop.member.new-password')
            <x-m::button variant="primary" block>{{ __('front.shop.reset_password') }}</x-m::button>
        </form>
    </x-m::card>
</x-m::page>
@endsection
