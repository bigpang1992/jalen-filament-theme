@php $forumTrade = \App\Support\AppModules::hasForum(); @endphp
<article class="jf-mall-order">
    <h2>{{ __('front.shop.order_no') }} {{ $order->number }}</h2>
    <p>{{ __('front.shop.status') }}: {{ $order->status?->getLabel() ?? $order->status }}</p>
    <p>{{ __('front.shop.pay_method') }}: {{ $order->paid_at ? __('front.shop.paid') : __('front.shop.unpaid') }}
        @if ($order->payment_method)
            · {{ \App\Support\FrontPage\AccountOrder::payLabel($order, $forumTrade) }}
        @endif
    </p>
    <ul class="jf-mall-lines jf-mall-lines--plain">
        @foreach ($order->orderItems as $item)
            <li>
                <div>
                    {{ \App\Support\ShopCatalog::productName($item->product?->slug ?? '', $item->product_name ?: $item->product?->name) }}
                    @if ($item->specs_label)
                        （{{ \App\Support\ShopCatalog::display($item->specs_label) }}）
                    @endif
                    <div class="jf-mall-muted">× {{ $item->qty }}</div>
                    @if ($forumTrade && $item->isRefunded())
                        <span class="jf-mall-tag">{{ __('forum_commerce.item_refunded') }} @money($item->refund_amount)</span>
                    @endif
                </div>
                <span class="jf-mall-price"><strong>@money($item->unit_price)</strong></span>
            </li>
        @endforeach
    </ul>
    <div class="jf-mall-quote">
        @if ((float) $order->discount_amount > 0)
            <div><span>{{ __('front.shop.coupon') }} {{ $order->coupon_code }}</span><span>-@money($order->discount_amount)</span></div>
        @endif
        @if ((float) $order->points_discount > 0)
            <div><span>{{ __('front.shop.points') }}</span><span>-@money($order->points_discount)</span></div>
        @endif
        @if ((float) ($order->forum_credit_discount ?? 0) > 0)
            <div><span>{{ __('front.forum.credits') }}</span><span>-@money($order->forum_credit_discount)</span></div>
        @endif
        @if ((float) ($order->tax_amount ?? 0) > 0)
            <div><span>{{ __('front.shop.tax') }}</span><span>@money($order->tax_amount)</span></div>
        @endif
        <div><span>{{ __('front.shop.shipping') }}</span><span>@money($order->shipping_price)</span></div>
        <div><span>{{ __('front.shop.payable') }}</span><strong>@money($order->total_price)</strong></div>
    </div>
    @if ($order->delivery_type === \App\Support\Shop\ShopDigital::DELIVERY)
        @include('front.forum.shop.order-deliveries')
    @else
    <p>{{ __('front.shop.delivery') }}: {{ $order->isPickup() ? __('front.shop.delivery_pickup') : __('front.shop.delivery_express') }}</p>
    @if ($forumTrade)
        @include('front.forum.shop.order-deliveries')
    @endif
    @endif
    @if ($order->isPickup() && $order->pickupStore)
        <p>{{ __('front.shop.pickup_store') }}: {{ \App\Support\ShopCatalog::display($order->pickupStore->name) }} · {{ \App\Support\ShopCatalog::display($order->pickupStore->city) }} {{ \App\Support\ShopCatalog::display($order->pickupStore->address) }} · {{ $order->pickupStore->phone }}</p>
        @if ($order->pickupStore->hours)
            <p>{{ __('front.shop.pickup_hours') }}: {{ $order->pickupStore->hours }}</p>
        @endif
        @if ($order->pickup_code)
            <p>{{ __('front.shop.pickup_code') }}: {{ $order->pickup_code }}</p>
        @endif
    @endif
    @if ($order->receiver_name)
        <p>{{ $order->receiver_name }} {{ $order->receiver_phone }}</p>
    @endif
    @if ($order->address && ! $order->isPickup())
        <p>{{ $order->address->city }} {{ $order->address->street }}</p>
    @endif
    @if ($order->invoice_type && $order->invoice_type !== 'none')
        <p>{{ __('front.shop.invoice') }}: {{ $order->invoice_title }} {{ $order->invoice_tax_no }}</p>
    @endif
    @if ($order->express_no)
        <p>{{ __('front.shop.express') }}: {{ $order->express_company }} {{ $order->express_no }}</p>
    @endif
    @if ($order->relationLoaded('traces') && $order->traces->isNotEmpty())
        <h3>{{ __('front.shop.tracks') }}</h3>
        <ol class="jf-mall-traces">
            @foreach ($order->traces as $trace)
                <li>{{ $trace->happened_at?->format('Y-m-d H:i') }} · {{ $trace->content }}</li>
            @endforeach
        </ol>
    @endif
    @if ($forumTrade)
        @include('front.forum.shop.late-payments')
    @endif
    @include('front.shop.partials-order-actions')
</article>
