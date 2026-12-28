@php
    use App\Support\AppModules;
    use App\Support\FrontPage\AccountOrder;
    use App\Support\Shop\ShopDigital;
    use App\Support\ShopCatalog;

    $forumTrade = AppModules::hasForum();
    $orderPayLabel = AccountOrder::payLabel($order, $forumTrade);
    $orderDigital = $order->delivery_type === ShopDigital::DELIVERY;
@endphp
<article class="jf-m-account-order">
    <header class="jf-m-account-orderhead">
        <x-m::badge :tone="AccountOrder::tone($order)">{{ __('front.shop.status') }}: {{ $order->status?->getLabel() ?? $order->status }}</x-m::badge>
        <h2><span>{{ __('front.shop.order_no') }}</span> <bdi>{{ $order->number }}</bdi></h2>
        <p>{{ __('front.shop.pay_method') }}: {{ $order->paid_at ? __('front.shop.paid') : __('front.shop.unpaid') }}@if ($orderPayLabel !== null) · {{ $orderPayLabel }}@endif</p>
    </header>

    <x-m::card as="section">
        <ul class="jf-m-account-lines">
            @foreach ($order->orderItems as $item)
                <li>
                    <div class="jf-m-account-lines__main">
                        <span class="jf-m-account-lines__name">{{ ShopCatalog::productName($item->product?->slug ?? '', $item->product_name ?: $item->product?->name) }}</span>
                        @if ($item->specs_label)
                            <span class="jf-m-muted">{{ ShopCatalog::display($item->specs_label) }}</span>
                        @endif
                        <span class="jf-m-muted" dir="ltr">× {{ $item->qty }}</span>
                        @if ($forumTrade && $item->isRefunded())
                            <x-m::badge tone="muted">{{ __('forum_commerce.item_refunded') }} @money($item->refund_amount)</x-m::badge>
                        @endif
                    </div>
                    <x-m::price :value="$item->unit_price" />
                </li>
            @endforeach
        </ul>
        <dl class="jf-m-kv jf-m-account-quote">
            @if ((float) $order->discount_amount > 0)
                <div><dt>{{ __('front.shop.coupon') }} {{ $order->coupon_code }}</dt><dd>-@money($order->discount_amount)</dd></div>
            @endif
            @if ((float) $order->points_discount > 0)
                <div><dt>{{ __('front.shop.points') }}</dt><dd>-@money($order->points_discount)</dd></div>
            @endif
            @if ((float) ($order->forum_credit_discount ?? 0) > 0)
                <div><dt>{{ __('front.forum.credits') }}</dt><dd>-@money($order->forum_credit_discount)</dd></div>
            @endif
            @if ((float) ($order->tax_amount ?? 0) > 0)
                <div><dt>{{ __('front.shop.tax') }}</dt><dd>@money($order->tax_amount)</dd></div>
            @endif
            <div><dt>{{ __('front.shop.shipping') }}</dt><dd>@money($order->shipping_price)</dd></div>
            <div class="jf-m-account-quote__total"><dt>{{ __('front.shop.payable') }}</dt><dd><strong>@money($order->total_price)</strong></dd></div>
        </dl>
    </x-m::card>

    <section class="jf-m-card jf-m-account-shipping">
        @if ($orderDigital)
            @include('front.forum.shop.order-deliveries')
        @else
            <p class="jf-m-account-shipping__type"><x-m::icon name="pin" size="18" />{{ __('front.shop.delivery') }}: {{ $order->isPickup() ? __('front.shop.delivery_pickup') : __('front.shop.delivery_express') }}</p>
            @if ($forumTrade)
                @include('front.forum.shop.order-deliveries')
            @endif
        @endif
        @if ($order->isPickup() && $order->pickupStore)
            <p>{{ __('front.shop.pickup_store') }}: {{ ShopCatalog::display($order->pickupStore->name) }} · {{ ShopCatalog::display($order->pickupStore->city) }} {{ ShopCatalog::display($order->pickupStore->address) }} · <bdi>{{ $order->pickupStore->phone }}</bdi></p>
            @if ($order->pickupStore->hours)
                <p>{{ __('front.shop.pickup_hours') }}: {{ $order->pickupStore->hours }}</p>
            @endif
            @if ($order->pickup_code)
                <p class="jf-m-account-pickup">{{ __('front.shop.pickup_code') }}: <strong dir="ltr">{{ $order->pickup_code }}</strong></p>
            @endif
        @endif
        @if ($order->receiver_name)
            <p class="jf-m-account-shipping__who">{{ $order->receiver_name }} <bdi>{{ $order->receiver_phone }}</bdi></p>
        @endif
        @if ($order->address && ! $order->isPickup())
            <p>{{ $order->address->city }} {{ $order->address->street }}</p>
        @endif
        @if ($order->invoice_type && $order->invoice_type !== 'none')
            <p>{{ __('front.shop.invoice') }}: {{ $order->invoice_title }} {{ $order->invoice_tax_no }}</p>
        @endif
        @if ($order->express_no)
            <p>{{ __('front.shop.express') }}: {{ $order->express_company }} <bdi>{{ $order->express_no }}</bdi></p>
        @endif
    </section>

    @if ($order->relationLoaded('traces') && $order->traces->isNotEmpty())
        <details class="jf-m-fold" open>
            <summary>{{ __('front.shop.tracks') }}</summary>
            <div class="jf-m-fold__body">
                <ol class="jf-m-account-traces">
                    @foreach ($order->traces as $trace)
                        <li>
                            <span>{{ $trace->content }}</span>
                            <time class="jf-m-muted" dir="ltr">{{ $trace->happened_at?->format('Y-m-d H:i') }}</time>
                        </li>
                    @endforeach
                </ol>
            </div>
        </details>
    @endif

    @if ($forumTrade)
        @include('front.forum.shop.late-payments')
    @endif

    <div class="jf-m-account-orderops">
        @include('front.shop.partials-order-actions', ['foldActions' => true])
    </div>
</article>
