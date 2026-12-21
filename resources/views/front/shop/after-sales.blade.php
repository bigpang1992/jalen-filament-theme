@extends('front.layouts.app')

@php
    $title = __('front.shop.after_sale');
    $description = __('front.shop.after_sale');
@endphp

@section('content')
@include('front.shop.partials-flash')
<div class="jf-container jf-mall-account">
    @include('front.shop.partials-account-nav')
    <section class="jf-mall-page">
        <div class="jf-mall-pagehead">
            <h1>{{ __('front.shop.after_sale') }}</h1>
        </div>
        @forelse ($sales as $sale)
            <article class="jf-mall-order">
                <p>{{ $sale->number }} · {{ $sale->type }} · {{ $sale->status }}</p>
                <p>{{ $sale->reason }}</p>
                @if ($sale->order)
                    <p><a href="{{ route('front.shop.order', ['number' => $sale->order->number]) }}">{{ $sale->order->number }}</a></p>
                @endif
                @if ($sale->return_express_no)
                    <p>{{ __('front.shop.return_express') }}: {{ $sale->return_express_company }} {{ $sale->return_express_no }}</p>
                @endif
                @if ($sale->status === 'pending' && $sale->order)
                    <form method="post" action="{{ route('front.shop.order.after_sale.cancel', ['number' => $sale->order->number, 'id' => $sale->id]) }}">
                        @csrf
                        <button class="jf-mall-btn--text" type="submit">{{ __('front.shop.after_sale_cancel') }}</button>
                    </form>
                @endif
            </article>
        @empty
            <div class="jf-mall-empty">
                <p>{{ __('front.shop.after_sale_empty') }}</p>
            </div>
        @endforelse
        <div class="jf-site-pager">{{ $sales->links() }}</div>
    </section>
</div>
@endsection
