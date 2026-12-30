@extends('front.layouts.app')

@section('content')
@include('front.shop.partials-flash')
<div class="jf-container jf-mall-account">
    @include('front.shop.partials-account-nav')
    <section class="jf-mall-page">
        <div class="jf-mall-pagehead">
            <h1>{{ __('front.shop.account') }}</h1>
        </div>
        <p>{{ __('front.shop.welcome_member') }}{{ $member->name }}</p>
        @if (! $member->hasVerifiedEmail())
            <div class="jf-mall-flash jf-mall-flash--err" role="status">
                <span>{{ __('front.shop.email_verify_hint') }}</span>
                <form method="post" action="{{ route('front.shop.email.resend') }}">
                    @csrf
                    <button class="jf-mall-btn--text" type="submit">{{ __('front.shop.email_verify_resend') }}</button>
                </form>
            </div>
        @endif
        <div class="jf-mall-statgrid">
            <article>
                <p>{{ __('front.shop.points') }}</p>
                <strong>{{ (int) $member->points }}</strong>
            </article>
            <article>
                <p>{{ __('front.shop.wallet') }}</p>
                <strong>@money($member->balance)</strong>
            </article>
            <article>
                <p>{{ __('front.shop.invite_code') }}</p>
                <strong>{{ $member->invite_code }}</strong>
            </article>
        </div>
        <p class="jf-mall-invite">{{ __('front.shop.invite') }}: {{ route('front.shop.register', ['invite' => $member->invite_code]) }}</p>
        <h2>{{ __('front.shop.my_orders') }}</h2>
        @forelse ($orders as $order)
            <article class="jf-mall-order jf-mall-order--row">
                <div>
                    <a href="{{ route('front.shop.order', ['number' => $order->number]) }}"><strong>{{ $order->number }}</strong></a>
                    <p class="jf-mall-muted">{{ $order->status?->getLabel() }}</p>
                </div>
                <span class="jf-mall-price"><strong>@money($order->total_price)</strong></span>
            </article>
        @empty
            <div class="jf-mall-empty">
                <p>{{ __('front.shop.order_missing') }}</p>
            </div>
        @endforelse
        <form method="post" action="{{ route('front.shop.logout') }}">
            @csrf
            <button class="jf-mall-btn--text" type="submit">{{ __('front.shop.logout') }}</button>
        </form>
    </section>
</div>
@endsection
