@extends('front.mobile.layouts.app')

@push('scripts')
    <script src="{{ asset('js/front-copy.js') }}" defer data-copy-ok="{{ __('front.copy.ok') }}" data-copy-fail="{{ __('front.copy.fail') }}"></script>
@endpush

@section('content')
<x-m::page class="jf-m-account jf-m-account-home">
    <header class="jf-m-account-hero">
        <span class="jf-m-avatar jf-m-avatar--lg" aria-hidden="true">{{ \App\Support\Forum\ForumLayout::initial((string) $member->name) }}</span>
        <div class="jf-m-account-hero__who">
            <h1>{{ __('front.shop.account') }}</h1>
            <p>{{ __('front.shop.welcome_member') }}{{ $member->name }}</p>
        </div>
    </header>

    <div class="jf-m-grid jf-m-account-stats">
        <a class="jf-m-stat" href="{{ route('front.shop.points') }}">
            <strong>{{ (int) $member->points }}</strong>
            <span>{{ __('front.shop.points') }}</span>
        </a>
        <a class="jf-m-stat" href="{{ route('front.shop.wallet') }}">
            <strong>@money($member->balance)</strong>
            <span>{{ __('front.shop.wallet') }}</span>
        </a>
    </div>

    @if (! $member->hasVerifiedEmail())
        <x-m::card as="section" class="jf-m-account-verify">
            <p class="jf-m-muted">{{ __('front.shop.email_verify_hint') }}</p>
            <form method="post" action="{{ route('front.shop.email.resend') }}">
                @csrf
                <x-m::button type="submit" variant="soft" size="sm">{{ __('front.shop.email_verify_resend') }}</x-m::button>
            </form>
        </x-m::card>
    @endif

    @include('front.mobile.shop.partials-account-nav')

    <x-m::card as="section" class="jf-m-account-invite">
        <dl class="jf-m-kv">
            <div><dt>{{ __('front.shop.invite_code') }}</dt><dd><strong dir="ltr">{{ $member->invite_code }}</strong></dd></div>
        </dl>
        <p class="jf-m-muted">{{ __('front.shop.invite') }}</p>
        <div class="jf-m-account-invite__row">
            <code id="jf-m-account-invite" dir="ltr">{{ route('front.shop.register', ['invite' => $member->invite_code]) }}</code>
            <x-m::button type="button" variant="soft" size="sm" data-copy data-copy-target="#jf-m-account-invite">{{ __('front_mobile_account.copy') }}</x-m::button>
        </div>
    </x-m::card>

    <x-m::section :title="__('front.shop.my_orders')" :more="route('front.shop.orders')">
        @if ($orders->isEmpty())
            <x-m::empty :message="__('front.shop.order_missing')" />
        @else
            <div class="jf-m-list">
                @foreach ($orders as $order)
                    @include('front.mobile.shop.member.order-row', ['row' => $order])
                @endforeach
            </div>
        @endif
    </x-m::section>

    <form method="post" action="{{ route('front.shop.logout') }}">
        @csrf
        <x-m::button variant="danger" block>{{ __('front.shop.logout') }}</x-m::button>
    </form>
</x-m::page>
@endsection
