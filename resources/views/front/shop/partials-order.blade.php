<article class="jf-mall-order">
    <h2>{{ __('front.shop.order_no') }} {{ $order->number }}</h2>
    <p>{{ __('front.shop.status') }}: {{ $order->status?->getLabel() ?? $order->status }}</p>
    <p>{{ __('front.shop.pay_method') }}: {{ $order->paid_at ? __('front.shop.paid') : __('front.shop.unpaid') }}
        @if ($order->payment_method)
            · {{ match ($order->payment_method) {
                'demo_online' => __('front.shop.pay_demo'),
                'wallet' => __('front.shop.pay_wallet'),
                default => __('front.shop.cod'),
            } }}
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
        @if ((float) ($order->tax_amount ?? 0) > 0)
            <div><span>{{ __('front.shop.tax') }}</span><span>@money($order->tax_amount)</span></div>
        @endif
        <div><span>{{ __('front.shop.shipping') }}</span><span>@money($order->shipping_price)</span></div>
        <div><span>{{ __('front.shop.payable') }}</span><strong>@money($order->total_price)</strong></div>
    </div>
    <p>{{ __('front.shop.delivery') }}: {{ $order->isPickup() ? __('front.shop.delivery_pickup') : __('front.shop.delivery_express') }}</p>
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
    @php
        $canAct = session('shop_last_order') === $order->number
            || (\App\Support\ShopMember::id() && (int) $order->customer_id === (int) \App\Support\ShopMember::id());
    @endphp
    @if ($canAct)
        <div class="jf-mall-actions">
            @if (! $order->paid_at && $order->status?->value !== 'cancelled')
                <form method="post" action="{{ route('front.shop.order.pay', ['number' => $order->number]) }}">
                    @csrf
                    <button class="jf-mall-btn" type="submit">{{ __('front.shop.pay_demo') }}</button>
                </form>
            @endif
            @if (in_array($order->status?->value, ['new', 'processing'], true))
                <form method="post" action="{{ route('front.shop.order.cancel', ['number' => $order->number]) }}">
                    @csrf
                    <button class="jf-mall-btn--text" type="submit">{{ __('front.shop.cancel_order') }}</button>
                </form>
            @endif
            @if ($order->status?->value === 'shipped')
                <form method="post" action="{{ route('front.shop.order.confirm', ['number' => $order->number]) }}">
                    @csrf
                    <button class="jf-mall-btn" type="submit">{{ __('front.shop.confirm_order') }}</button>
                </form>
            @endif
        </div>
        @if (in_array($order->status?->value, ['shipped', 'delivered'], true))
            <form method="post" action="{{ route('front.shop.order.after_sale', ['number' => $order->number]) }}" class="jf-mall-form">
                @csrf
                <h3>{{ __('front.shop.after_sale') }}</h3>
                <label>{{ __('front.shop.after_sale') }}
                    <select name="type">
                        <option value="refund">{{ __('front.shop.refund') }}</option>
                        <option value="return">{{ __('front.shop.return_goods') }}</option>
                    </select>
                </label>
                <label>{{ __('front.shop.after_sale_reason') }}
                    @if (($rmaReasons ?? collect())->isNotEmpty())
                        <select name="reason" required>
                            <option value="">{{ __('front.shop.pick_reason') }}</option>
                            @foreach ($rmaReasons as $reason)
                                <option value="{{ $reason->name }}">{{ \App\Support\ShopCatalog::display($reason->name) }}</option>
                            @endforeach
                        </select>
                    @else
                        <input type="text" name="reason" required maxlength="200">
                    @endif
                </label>
                <label>{{ __('front.shop.notes') }}<textarea name="detail" rows="2" maxlength="400"></textarea></label>
                <button class="jf-mall-btn" type="submit">{{ __('front.shop.after_sale') }}</button>
            </form>
        @endif
        @if ($order->status?->value === 'delivered')
            @foreach ($order->orderItems as $item)
                <form method="post" action="{{ route('front.shop.order.review', ['number' => $order->number]) }}" class="jf-mall-form">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $item->product_id }}">
                    <h3>{{ __('front.shop.review') }} · {{ \App\Support\ShopCatalog::productName($item->product?->slug ?? '', $item->product_name) }}</h3>
                    <label>{{ __('front.shop.rating') }}
                        <select name="rating">
                            @for ($i = 5; $i >= 1; $i--)
                                <option value="{{ $i }}">{{ $i }}</option>
                            @endfor
                        </select>
                    </label>
                    <label>{{ __('front.shop.review') }}<textarea name="content" rows="2" required maxlength="400"></textarea></label>
                    <button class="jf-mall-btn" type="submit">{{ __('front.shop.review') }}</button>
                </form>
            @endforeach
        @endif
    @endif
    @if ($order->relationLoaded('afterSales') && $order->afterSales->isNotEmpty())
        <h3>{{ __('front.shop.after_sale') }}</h3>
        <ul>
            @foreach ($order->afterSales as $sale)
                <li>{{ $sale->number }} · {{ $sale->type }} · {{ $sale->status }} · {{ $sale->reason }}</li>
                @if ($canAct && $sale->status === 'pending')
                    <form method="post" action="{{ route('front.shop.order.after_sale.cancel', ['number' => $order->number, 'id' => $sale->id]) }}">
                        @csrf
                        <button class="jf-mall-btn--text" type="submit">{{ __('front.shop.after_sale_cancel') }}</button>
                    </form>
                @endif
                @if ($canAct && $sale->type === 'return' && in_array($sale->status, ['approved', 'returning'], true))
                    <form method="post" action="{{ route('front.shop.order.after_sale.return', ['number' => $order->number]) }}" class="jf-mall-form">
                        @csrf
                        <label>{{ __('front.shop.express') }}<input type="text" name="return_express_company" value="{{ $sale->return_express_company }}" required maxlength="80"></label>
                        <label>{{ __('front.shop.return_express_no') }}<input type="text" name="return_express_no" value="{{ $sale->return_express_no }}" required maxlength="80"></label>
                        <button class="jf-mall-btn" type="submit">{{ __('front.shop.return_sent') }}</button>
                    </form>
                @endif
            @endforeach
        </ul>
    @endif
</article>
