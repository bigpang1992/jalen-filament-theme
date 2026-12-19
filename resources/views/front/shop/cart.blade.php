@extends('front.layouts.app')

@php
    $title = __('front.shop.cart');
    $description = __('front.shop.cart');
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-page">
    <h1>{{ __('front.shop.cart') }}</h1>
    @if ($lines->isEmpty())
        <p>{{ __('front.shop.cart_empty') }}</p>
        <a class="jf-mall-btn" href="{{ route('front.cms.products') }}">{{ __('front.shop.shop_now') }}</a>
    @else
        <table class="jf-mall-table">
            <thead>
                <tr>
                    <th>{{ __('front.shop.goods') }}</th>
                    <th>{{ __('front.shop.price') }}</th>
                    <th>{{ __('front.shop.qty') }}</th>
                    <th>{{ __('front.shop.line_total') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lines as $line)
                    @php $product = $line['product']; @endphp
                    <tr>
                        <td>
                            <a href="{{ route('front.cms.products.show', ['slug' => $product->slug]) }}">
                                {{ \App\Support\ShopCatalog::productName($product->slug, $product->name) }}
                            </a>
                            @if ($line['specs_label'])
                                <div>{{ $line['specs_label'] }}</div>
                            @endif
                            @if ($line['seckill'])
                                <div>{{ __('front.shop.seckill') }}</div>
                            @endif
                            @if ($line['group_id'])
                                <div>{{ __('front.shop.group') }}</div>
                            @endif
                        </td>
                        <td>¥{{ number_format((float) $line['price'], 2) }}</td>
                        <td>
                            <form method="post" action="{{ route('front.shop.cart.update') }}">
                                @csrf
                                <input type="hidden" name="key" value="{{ $line['key'] }}">
                                <input type="number" name="qty" value="{{ $line['qty'] }}" min="0" max="99">
                                <button type="submit">{{ __('front.shop.update') }}</button>
                            </form>
                        </td>
                        <td>¥{{ number_format($line['line'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p>{{ __('front.shop.subtotal') }}：¥{{ number_format($subtotal, 2) }}</p>
        <p>{{ __('front.shop.shipping') }}：¥{{ number_format($shipping, 2) }}</p>
        <p><strong>{{ __('front.shop.payable') }}：¥{{ number_format($subtotal + $shipping, 2) }}</strong></p>
        <a class="jf-mall-btn" href="{{ route('front.shop.checkout') }}">{{ __('front.shop.checkout') }}</a>
    @endif
</section>
@endsection
