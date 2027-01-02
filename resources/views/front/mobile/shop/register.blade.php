@extends('front.mobile.layouts.app')

@php
    $mobileChrome = 'focus';
@endphp

@section('content')
<x-m::page class="jf-m-account-auth" :title="__('front.shop.register')" :lead="__('front.shop.home_lead')" :kicker="$siteName">
    <x-m::card as="section">
        <form method="post" action="{{ route('front.shop.register.submit') }}" class="jf-m-form">
            @csrf
            <x-m::field :label="__('front.cms.name')">
                <input type="text" name="name" value="{{ old('name') }}" required maxlength="80" autocomplete="name" enterkeyhint="next">
            </x-m::field>
            <x-m::field :label="__('front.cms.email')">
                <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" enterkeyhint="next" dir="ltr">
            </x-m::field>
            @if (\App\Support\AppModules::hasForum())
                <x-m::field :label="__('front.forum.username')">
                    <input type="text" name="username" value="{{ old('username') }}" minlength="2" maxlength="20" placeholder="{{ __('front.forum.username_hint') }}" autocomplete="username" autocapitalize="none" spellcheck="false" enterkeyhint="next">
                </x-m::field>
                <x-m::field :label="__('front.cms.phone').' ('.__('front.forum.optional').')'">
                    <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="40" autocomplete="tel" inputmode="tel" enterkeyhint="next" dir="ltr">
                </x-m::field>
                <div class="jf-forum-trap" aria-hidden="true"><input type="text" name="{{ \App\Support\Forum\ForumRegistration::HONEYPOT }}" tabindex="-1" autocomplete="off"></div>
            @else
                <x-m::field :label="__('front.cms.phone')">
                    <input type="tel" name="phone" value="{{ old('phone') }}" required maxlength="40" autocomplete="tel" inputmode="tel" enterkeyhint="next" dir="ltr">
                </x-m::field>
            @endif
            <x-m::field :label="__('front.shop.password')">
                <input type="password" name="password" required minlength="6" autocomplete="new-password" enterkeyhint="next">
            </x-m::field>
            <x-m::field :label="__('front.shop.invite_code')">
                <input type="text" name="invite_code" value="{{ old('invite_code', request('invite', request('ref', \App\Support\Distribution\DistributionAttribution::currentCode()))) }}" maxlength="16" autocomplete="off" autocapitalize="characters" spellcheck="false" enterkeyhint="done" dir="ltr">
            </x-m::field>
            <x-m::button variant="primary" block>{{ __('front.shop.register') }}</x-m::button>
        </form>
        @include('front.mobile.shop.member.social-login')
    </x-m::card>
    <x-m::card as="section" class="jf-m-account-authmore">
        <p class="jf-m-kicker">{{ __('front.shop.login') }}</p>
        <p class="jf-m-lead">{{ __('front.shop.welcome') }}</p>
        <x-m::button variant="soft" block :href="route('front.shop.login')">{{ __('front.shop.login') }}</x-m::button>
    </x-m::card>
</x-m::page>
@endsection
