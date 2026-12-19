<article class="jf-mall-order">
    <h2>{{ __('front.shop.order_no') }} {{ $order->number }}</h2>
    <p>{{ __('front.shop.status') }}：{{ $order->status?->getLabel() ?? $order->status }}</p>
    <p>{{ __('front.shop.pay_method') }}：{{ $order->paid_at ? __('front.shop.paid') : __('front.shop.unpaid') }}
        @if ($order->payment_method)
            · {{ $order->payment_method === 'demo_online' ? __('front.shop.pay_demo') : __('front.shop.cod') }}
        @endif
    </p>
    <ul>
        @foreach ($order->orderItems as $item)
            <li>
                {{ $item->product_name ?: \App\Support\ShopCatalog::productName($item->product?->slug ?? '', $item->product?->name) }}
                @if ($item->specs_label)
                    （{{ $item->specs_label }}）
                @endif
                × {{ $item->qty }}
                · ¥{{ number_format((float) $item->unit_price, 2) }}
            </li>
        @endforeach
    </ul>
    @if ((float) $order->discount_amount > 0)
        <p>{{ __('front.shop.coupon') }}：-¥{{ number_format((float) $order->discount_amount, 2) }} {{ $order->coupon_code }}</p>
    @endif
    @if ((float) $order->points_discount > 0)
        <p>{{ __('front.shop.points') }}：-¥{{ number_format((float) $order->points_discount, 2) }}</p>
    @endif
    <p>{{ __('front.shop.shipping') }}：¥{{ number_format((float) $order->shipping_price, 2) }}</p>
    <p><strong>{{ __('front.shop.payable') }}：¥{{ number_format((float) $order->total_price, 2) }}</strong></p>
    @if ($order->receiver_name)
        <p>{{ $order->receiver_name }} {{ $order->receiver_phone }}</p>
    @endif
    @if ($order->address)
        <p>{{ $order->address->city }} {{ $order->address->street }}</p>
    @endif
    @if ($order->invoice_type && $order->invoice_type !== 'none')
        <p>{{ __('front.shop.invoice') }}：{{ $order->invoice_title }} {{ $order->invoice_tax_no }}</p>
    @endif
    @if ($order->express_no)
        <p>{{ __('front.shop.express') }}：{{ $order->express_company }} {{ $order->express_no }}</p>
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
                    <button type="submit">{{ __('front.shop.cancel_order') }}</button>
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
                <label>{{ __('front.shop.after_sale_reason') }}<input type="text" name="reason" required maxlength="200"></label>
                <label>{{ __('front.shop.notes') }}<textarea name="detail" rows="2" maxlength="400"></textarea></label>
                <button type="submit">{{ __('front.shop.after_sale') }}</button>
            </form>
        @endif
        @if ($order->status?->value === 'delivered')
            @foreach ($order->orderItems as $item)
                <form method="post" action="{{ route('front.shop.order.review', ['number' => $order->number]) }}" class="jf-mall-form">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $item->product_id }}">
                    <h3>{{ __('front.shop.review') }} · {{ $item->product_name }}</h3>
                    <label>{{ __('front.shop.rating') }}
                        <select name="rating">
                            @for ($i = 5; $i >= 1; $i--)
                                <option value="{{ $i }}">{{ $i }}</option>
                            @endfor
                        </select>
                    </label>
                    <label>{{ __('front.shop.review') }}<textarea name="content" rows="2" required maxlength="400"></textarea></label>
                    <button type="submit">{{ __('front.shop.review') }}</button>
                </form>
            @endforeach
        @endif
    @endif
    @if ($order->relationLoaded('afterSales') && $order->afterSales->isNotEmpty())
        <h3>{{ __('front.shop.after_sale') }}</h3>
        <ul>
            @foreach ($order->afterSales as $sale)
                <li>{{ $sale->number }} · {{ $sale->type }} · {{ $sale->status }} · {{ $sale->reason }}</li>
            @endforeach
        </ul>
    @endif
</article>
