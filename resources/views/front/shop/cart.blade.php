@extends('front.layouts.app')

@php
    $title = __('front.shop.cart');
    $description = __('front.shop.cart');
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-page">
    <ol class="jf-mall-steps">
        <li class="is-current">{{ __('front.shop.cart') }}</li>
        <li>{{ __('front.shop.checkout') }}</li>
        <li>{{ __('front.shop.place_order') }}</li>
    </ol>
    <div class="jf-mall-pagehead">
        <h1>{{ __('front.shop.cart') }}</h1>
    </div>
    @if ($lines->isEmpty())
        <div class="jf-mall-empty">
            <p>{{ __('front.shop.cart_empty') }}</p>
            <a class="jf-mall-btn" href="{{ route('front.cms.products') }}">{{ __('front.shop.shop_now') }}</a>
        </div>
    @else
        @if (\App\Support\Shop\ShopDigital::cartMode($lines) === 'mixed')
            @include('front.forum.shop.cart-split')
        @endif
        <form method="post" action="{{ route('front.shop.cart.select') }}" id="jf-mall-cart-select">
            @csrf
        </form>
        <table class="jf-mall-table">
            <thead>
                <tr>
                    <th>{{ __('front.shop.select') }}</th>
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
                            <input form="jf-mall-cart-select" type="checkbox" name="keys[]" value="{{ $line['key'] }}" @checked($line['selected'])>
                        </td>
                        <td>
                            <div class="jf-mall-goods">
                                <img src="{{ \App\Support\ShopPlaceholder::product($product) }}" alt="" loading="lazy" decoding="async">
                                <div>
                                    <a href="{{ \App\Support\Shop\ShopDigital::url($product) }}">
                                        {{ \App\Support\ShopCatalog::productName($product->slug, $product->name) }}
                                    </a>
                                    @if (\App\Support\Shop\ShopDigital::isDigital($product))
                                        <span class="jf-mall-tag">{{ __('front.forum.kind_'.\App\Support\Shop\ShopDigital::kindOf($product)->value) }}</span>
                                    @endif
                                    @if ($line['specs_label'])
                                        <div class="jf-mall-muted">{{ \App\Support\ShopCatalog::display($line['specs_label']) }}</div>
                                    @endif
                                    @if ($line['seckill'])
                                        <span class="jf-mall-tag">{{ __('front.shop.seckill') }}</span>
                                    @endif
                                    @if ($line['group_id'])
                                        <span class="jf-mall-tag">{{ __('front.shop.group') }}</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="jf-mall-price"><strong>@money($line['price'])</strong></td>
                        <td>
                            <form method="post" action="{{ route('front.shop.cart.update') }}" class="jf-mall-qty">
                                @csrf
                                <input type="hidden" name="key" value="{{ $line['key'] }}">
                                <input type="number" name="qty" value="{{ $line['qty'] }}" min="0" max="99">
                                <button class="jf-mall-btn--text" type="submit">{{ __('front.shop.update') }}</button>
                            </form>
                        </td>
                        <td class="jf-mall-price"><strong>@money($line['line'])</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="jf-mall-summarybar">
            <button form="jf-mall-cart-select" class="jf-mall-btn--text" type="submit">{{ __('front.shop.apply_select') }}</button>
            <div class="jf-mall-summarybar__sum">
                <span>{{ __('front.shop.subtotal') }}: @money($subtotal)</span>
                @if (($tax ?? 0) > 0)
                    <span>{{ __('front.shop.tax') }}: @money($tax)</span>
                @endif
                <span>{{ __('front.shop.shipping') }}: @money($shipping)</span>
                <strong>{{ __('front.shop.payable') }}: @money($payable ?? ($subtotal + $shipping))</strong>
                <a class="jf-mall-btn" href="{{ route('front.shop.checkout') }}">{{ __('front.shop.checkout') }}</a>
            </div>
        </div>
    @endif
</section>
@endsection
