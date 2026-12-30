@extends('front.mobile.layouts.account')

@section('account')
<x-m::card as="section">
    <dl class="jf-m-kv jf-m-account-identity">
        <div><dt>{{ __('front.cms.email') }}</dt><dd dir="ltr">{{ $member->email }}</dd></div>
        @if ($forumProfile)
            <div><dt>{{ __('front.forum.username') }}</dt><dd>{{ $forumProfile->username }}</dd></div>
        @endif
    </dl>
    <form method="post" action="{{ route('front.shop.profile.save') }}" class="jf-m-form">
        @csrf
        <x-m::field :label="__('front.cms.name')">
            <input type="text" name="name" value="{{ old('name', $member->name) }}" required maxlength="80" autocomplete="name" enterkeyhint="next">
        </x-m::field>
        <x-m::field :label="__('front.cms.phone')">
            <input type="tel" name="phone" value="{{ old('phone', $member->phone) }}" @required(! $forumProfile) maxlength="40" autocomplete="tel" inputmode="tel" enterkeyhint="{{ $forumProfile ? 'next' : 'done' }}" dir="ltr">
        </x-m::field>
        @if ($forumProfile)
            <x-m::field :label="__('front.forum.signature')">
                <input type="text" name="signature" value="{{ old('signature', $forumProfile->signature) }}" maxlength="120" enterkeyhint="done">
            </x-m::field>
        @endif
        <x-m::button variant="primary" block>{{ __('front.cms.submit') }}</x-m::button>
    </form>
</x-m::card>

<details class="jf-m-fold">
    <summary>{{ __('front.shop.change_password') }}</summary>
    <div class="jf-m-fold__body">
        <form method="post" action="{{ route('front.shop.password.save') }}" class="jf-m-form">
            @csrf
            @unless ($socialOnly ?? false)
                <x-m::field :label="__('front.shop.current_password')">
                    <input type="password" name="current_password" required autocomplete="current-password" enterkeyhint="next">
                </x-m::field>
            @endunless
            @include('front.mobile.shop.member.new-password')
            <x-m::button variant="primary" block>{{ __('front.shop.change_password') }}</x-m::button>
        </form>
    </div>
</details>

@if (($socialProviders ?? []) !== [])
    <details class="jf-m-fold" open>
        <summary>{{ __('front.shop.social_accounts') }}</summary>
        <div class="jf-m-fold__body">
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
                                <x-m::button variant="soft" type="submit">{{ __('front.shop.social_unlink') }}</x-m::button>
                            </form>
                        @else
                            <x-m::button variant="soft" :href="route('front.shop.social.redirect', ['provider' => $key])">{{ __('front.shop.social_bind') }}</x-m::button>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </details>
@endif
@endsection
