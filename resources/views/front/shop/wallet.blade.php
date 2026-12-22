@extends('front.layouts.app')

@php
    $title = __('front.shop.wallet');
    $description = __('front.shop.wallet');
@endphp

@section('content')
@include('front.shop.partials-flash')
<div class="jf-container jf-mall-account">
    @include('front.shop.partials-account-nav')
    <section class="jf-mall-page">
        <div class="jf-mall-pagehead">
            <h1>{{ __('front.shop.wallet') }}</h1>
        </div>
        <div class="jf-mall-statgrid">
            <article>
                <p>{{ __('front.shop.wallet') }}</p>
                <strong>@money($member->balance)</strong>
            </article>
        </div>
        <p class="jf-mall-muted">{{ ! empty($canRecharge) ? __('front.shop.wallet_lead') : __('front.shop.wallet_recharge_closed') }}</p>
        @if (! empty($canRecharge))
        <form method="post" action="{{ route('front.shop.wallet.recharge') }}" class="jf-mall-form">
            @csrf
            <label>{{ __('front.shop.wallet_amount') }}<input type="number" name="amount" min="1" max="5000" step="0.01" value="50" required></label>
            <button class="jf-mall-btn" type="submit">{{ __('front.shop.wallet_recharge') }}</button>
        </form>
        @endif
        <h2>{{ __('front.shop.wallet_logs') }}</h2>
        <ul class="jf-mall-news">
            @forelse ($logs as $log)
                <li>{{ $log->created_at?->format('Y-m-d H:i') }} · {{ $log->reason }} · {{ $log->delta }} · @money($log->balance)</li>
            @empty
                <li>{{ __('front.shop.empty') }}</li>
            @endforelse
        </ul>
        <div class="jf-site-pager">{{ $logs->links() }}</div>
    </section>
</div>
@endsection
