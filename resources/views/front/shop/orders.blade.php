@extends('front.layouts.app')

@php
    $title = __('front.shop.orders');
    $description = __('front.shop.orders_lead');
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-page">
    <h1>{{ __('front.shop.orders') }}</h1>
    @if ($mine)
        <h2>{{ __('front.shop.my_orders') }}</h2>
        @forelse ($mine as $item)
            <p>
                <a href="{{ route('front.shop.order', ['number' => $item->number]) }}">{{ $item->number }}</a>
                · {{ $item->status?->getLabel() }}
                · ¥{{ number_format((float) $item->total_price, 2) }}
            </p>
        @empty
            <p>{{ __('front.shop.order_missing') }}</p>
        @endforelse
        {{ $mine->links() }}
    @endif
    <p>{{ __('front.shop.orders_lead') }}</p>
    <form method="get" action="{{ route('front.shop.orders') }}" class="jf-mall-form">
        <label>{{ __('front.shop.order_no') }}<input type="text" name="number" value="{{ $number }}" required></label>
        <label>{{ __('front.cms.phone') }}<input type="text" name="phone" value="{{ $phone }}" required></label>
        <button class="jf-mall-btn" type="submit">{{ __('front.shop.lookup') }}</button>
    </form>
    @if ($order)
        @include('front.shop.partials-order', ['order' => $order])
    @elseif ($searched)
        <p>{{ __('front.shop.order_missing') }}</p>
    @endif
</section>
@endsection
