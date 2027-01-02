@extends('front.layouts.app')

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-auth">
    <div class="jf-mall-auth__card">
        <h1>{{ __('front.shop.register') }}</h1>
        <div class="jf-mall-auth__split">
            <div class="jf-mall-auth__col">
                <p class="jf-mall-auth__kicker">{{ __('front.shop.login') }}</p>
                <p class="jf-mall-auth__lead">{{ __('front.shop.welcome') }}</p>
                <p class="jf-mall-auth__links">
                    <a class="jf-mall-btn" href="{{ route('front.shop.login') }}">{{ __('front.shop.login') }}</a>
                </p>
            </div>
            <div class="jf-mall-auth__col">
                <p class="jf-mall-auth__kicker">{{ __('front.shop.register') }}</p>
                <p class="jf-mall-auth__lead">{{ __('front.shop.home_lead') }}</p>
                <form method="post" action="{{ route('front.shop.register.submit') }}" class="jf-mall-form jf-mall-form--wide">
                    @csrf
                    <label>{{ __('front.cms.name') }}<input type="text" name="name" value="{{ old('name') }}" required maxlength="80"></label>
                    <label>{{ __('front.cms.email') }}<input type="email" name="email" value="{{ old('email') }}" required></label>
                    @if (\App\Support\AppModules::hasForum())
                        <label>{{ __('front.forum.username') }}<input type="text" name="username" value="{{ old('username') }}" minlength="2" maxlength="20" placeholder="{{ __('front.forum.username_hint') }}"></label>
                        <label>{{ __('front.cms.phone') }} ({{ __('front.forum.optional') }})<input type="text" name="phone" value="{{ old('phone') }}" maxlength="40"></label>
                        <div class="jf-forum-trap" aria-hidden="true"><input type="text" name="{{ \App\Support\Forum\ForumRegistration::HONEYPOT }}" tabindex="-1" autocomplete="off"></div>
                    @else
                    <label>{{ __('front.cms.phone') }}<input type="text" name="phone" value="{{ old('phone') }}" required maxlength="40"></label>
                    @endif
                    <label>{{ __('front.shop.password') }}<input type="password" name="password" required minlength="6"></label>
                    <label>{{ __('front.shop.invite_code') }}<input type="text" name="invite_code" value="{{ old('invite_code', request('invite', request('ref', \App\Support\Distribution\DistributionAttribution::currentCode()))) }}" maxlength="16"></label>
                    <button class="jf-mall-btn" type="submit">{{ __('front.shop.register') }}</button>
                </form>
                @include('front.shop.partials-social-login')
            </div>
        </div>
    </div>
</section>
@endsection
