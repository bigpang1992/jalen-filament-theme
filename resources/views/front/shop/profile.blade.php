@extends('front.layouts.app')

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
            <label>{{ __('front.cms.phone') }}<input type="text" name="phone" value="{{ old('phone', $member->phone) }}" @required(! $forumProfile) maxlength="40"></label>
            @if ($forumProfile)
                <p>{{ __('front.forum.username') }}: {{ $forumProfile->username }}</p>
                <label>{{ __('front.forum.signature') }}<input type="text" name="signature" value="{{ old('signature', $forumProfile->signature) }}" maxlength="120"></label>
            @endif
            <p>{{ __('front.cms.email') }}: {{ $member->email }}</p>
            <button class="jf-mall-btn" type="submit">{{ __('front.cms.submit') }}</button>
        </form>
        <h2>{{ __('front.shop.change_password') }}</h2>
        <form method="post" action="{{ route('front.shop.password.save') }}" class="jf-mall-form">
            @csrf
            @unless ($socialOnly ?? false)
                <label>{{ __('front.shop.current_password') }}<input type="password" name="current_password" required></label>
            @endunless
            <label>{{ __('front.shop.password') }}<input type="password" name="password" required minlength="6"></label>
            <label>{{ __('front.shop.password_confirm') }}<input type="password" name="password_confirmation" required minlength="6"></label>
            <button class="jf-mall-btn" type="submit">{{ __('front.shop.change_password') }}</button>
        </form>
        @if (($socialProviders ?? []) !== [])
            <div class="jf-social-profile">
                <h2>{{ __('front.shop.social_accounts') }}</h2>
                <ul class="jf-social-profile__list">
                    @foreach ($socialProviders as $key => $provider)
                        @php($linked = ($socialAccounts ?? collect())->get($key))
                        <li class="jf-social-profile__row">
                            <div class="jf-social-profile__meta">
                                <strong>{{ $provider['label'] }}</strong>
                                <span class="jf-social-profile__status">{{ $linked ? ($linked->email ?: __('front.shop.social_connected')) : __('front.shop.social_not_connected') }}</span>
                            </div>
                            @if ($linked)
                                <form method="post" action="{{ route('front.shop.social.unlink', ['provider' => $key]) }}">
                                    @csrf
                                    <button class="jf-social-auth__btn" type="submit">{{ __('front.shop.social_unlink') }}</button>
                                </form>
                            @else
                                <a class="jf-social-auth__btn" href="{{ route('front.shop.social.redirect', ['provider' => $key]) }}">{{ __('front.shop.social_bind') }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>
</div>
@endsection
