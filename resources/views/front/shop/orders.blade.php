@extends('front.layouts.app')

@php
    $title = __('front.shop.orders');
    $description = __('front.shop.orders_lead');
@endphp

@section('content')
@include('front.shop.partials-flash')
<div class="{{ $mine ? 'jf-container jf-mall-account' : '' }}">
    @if ($mine)
        @include('front.shop.partials-account-nav')
    @endif
    <section class="{{ $mine ? 'jf-mall-page' : 'jf-container jf-mall-page' }}">
        <div class="jf-mall-pagehead">
            <h1>{{ __('front.shop.orders') }}</h1>
        </div>
        @if ($mine)
            <nav class="jf-mall-filters">
                <a class="{{ ($status ?? '') === '' ? 'is-active' : '' }}" href="{{ route('front.shop.orders') }}">{{ __('front.shop.order_all') }}</a>
                <a class="{{ ($status ?? '') === 'unpaid' ? 'is-active' : '' }}" href="{{ route('front.shop.orders', ['status' => 'unpaid']) }}">{{ __('front.shop.unpaid') }}</a>
                <a class="{{ ($status ?? '') === 'new' ? 'is-active' : '' }}" href="{{ route('front.shop.orders', ['status' => 'new']) }}">{{ __('front.shop.order_new') }}</a>
                <a class="{{ ($status ?? '') === 'processing' ? 'is-active' : '' }}" href="{{ route('front.shop.orders', ['status' => 'processing']) }}">{{ __('front.shop.order_processing') }}</a>
                <a class="{{ ($status ?? '') === 'shipped' ? 'is-active' : '' }}" href="{{ route('front.shop.orders', ['status' => 'shipped']) }}">{{ __('front.shop.order_shipped') }}</a>
                <a class="{{ ($status ?? '') === 'delivered' ? 'is-active' : '' }}" href="{{ route('front.shop.orders', ['status' => 'delivered']) }}">{{ __('front.shop.order_delivered') }}</a>
            </nav>
            <h2>{{ __('front.shop.my_orders') }}</h2>
            @forelse ($mine as $item)
                <article class="jf-mall-order jf-mall-order--row">
                    <div>
                        <a href="{{ route('front.shop.order', ['number' => $item->number]) }}"><strong>{{ $item->number }}</strong></a>
                        <p class="jf-mall-muted">{{ $item->status?->getLabel() }}</p>
                    </div>
                    <span class="jf-mall-price"><strong>¥{{ number_format((float) $item->total_price, 2) }}</strong></span>
                </article>
            @empty
                <div class="jf-mall-empty">
                    <p>{{ __('front.shop.order_missing') }}</p>
                </div>
            @endforelse
            <div class="jf-site-pager">{{ $mine->links() }}</div>
        @endif
        <p class="jf-mall-muted">{{ __('front.shop.orders_lead') }}</p>
        <form method="get" action="{{ route('front.shop.orders') }}" class="jf-mall-form">
            <label>{{ __('front.shop.order_no') }}<input type="text" name="number" value="{{ $number }}" required></label>
            <label>{{ __('front.cms.phone') }}<input type="text" name="phone" value="{{ $phone }}" required></label>
            <button class="jf-mall-btn" type="submit">{{ __('front.shop.lookup') }}</button>
        </form>
        @if ($order)
            @include('front.shop.partials-order', ['order' => $order, 'rmaReasons' => $rmaReasons ?? collect()])
        @elseif ($searched)
            <div class="jf-mall-empty">
                <p>{{ __('front.shop.order_missing') }}</p>
            </div>
        @endif
    </section>
</div>
@endsection
