@extends('front.mobile.layouts.app')

@php
    $orderFilters = [
        '' => 'order_all',
        'unpaid' => 'unpaid',
        'new' => 'order_new',
        'processing' => 'order_processing',
        'shipped' => 'order_shipped',
        'delivered' => 'order_delivered',
    ];
    $orderFilter = $status ?? '';
@endphp

@section('content')
<div class="jf-m-page jf-m-account">
    @if ($mine)
        @include('front.mobile.shop.partials-account-nav')
    @endif
    <header class="jf-m-pagehead"><h1>{{ __('front.shop.orders') }}</h1></header>
    {!! \App\Support\Feedback\FrontFeedbackPage::SLOT !!}

    @if ($mine)
        <x-m::chips :label="__('front.shop.status')" class="jf-m-account-filters">
            @foreach ($orderFilters as $filterKey => $filterLabel)
                <a class="{{ $orderFilter === $filterKey ? 'is-active' : '' }}" href="{{ $filterKey === '' ? route('front.shop.orders') : route('front.shop.orders', ['status' => $filterKey]) }}" @if ($orderFilter === $filterKey) aria-current="page" @endif>{{ __('front.shop.'.$filterLabel) }}</a>
            @endforeach
        </x-m::chips>
        <x-m::section :title="__('front.shop.my_orders')">
            @if ($mine->isEmpty())
                <x-m::empty :message="__('front.shop.order_missing')" />
            @else
                <div class="jf-m-list">
                    @foreach ($mine as $item)
                        @include('front.mobile.shop.member.order-row', ['row' => $item])
                    @endforeach
                </div>
            @endif
            {{ $mine->links('front.mobile.pagination') }}
        </x-m::section>
        <details class="jf-m-fold" @if ($searched) open @endif>
            <summary>{{ __('front.shop.lookup') }}</summary>
            <div class="jf-m-fold__body">
                @include('front.mobile.shop.member.order-lookup')
            </div>
        </details>
    @else
        <x-m::card as="section">
            @include('front.mobile.shop.member.order-lookup')
        </x-m::card>
    @endif

    @if ($order)
        @include('front.mobile.shop.partials-order', ['order' => $order, 'rmaReasons' => $rmaReasons ?? collect()])
    @elseif ($searched)
        <x-m::empty :message="__('front.shop.order_missing')" />
    @endif
</div>
@endsection
