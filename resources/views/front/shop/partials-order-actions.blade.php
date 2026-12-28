@php
    $forumTrade ??= \App\Support\AppModules::hasForum();
    $canAct ??= \App\Support\Shop\ShopForumOrderActions::canAct($order);
    $foldActions ??= false;
@endphp
@if ($canAct)
    <div class="jf-mall-actions">
        @if ($forumTrade && ! $order->paid_at && $order->status?->value !== 'cancelled')
            @include('front.forum.shop.order-pay')
        @elseif (! $order->paid_at && $order->status?->value !== 'cancelled')
            <form method="post" action="{{ route('front.shop.order.pay', ['number' => $order->number]) }}">
                @csrf
                <button class="jf-mall-btn" type="submit">{{ __('front.shop.pay_demo') }}</button>
            </form>
        @endif
        @if (in_array($order->status?->value, ['new', 'processing'], true) && (! $forumTrade || \App\Support\Shop\ShopDigitalAfterSale::isRefundable($order, $order->orderItems, true)))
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
    @if ($forumTrade ? \App\Support\Shop\ShopAfterSales::canApply($order) : in_array($order->status?->value, ['shipped', 'delivered'], true))
        @if ($foldActions)
        <details class="jf-m-fold jf-m-account-orderfold">
            <summary>{{ __('front.shop.after_sale') }}</summary>
        @endif
        <form method="post" action="{{ route('front.shop.order.after_sale', ['number' => $order->number]) }}" class="jf-mall-form">
            @csrf
            @unless ($foldActions)
            <h3>{{ __('front.shop.after_sale') }}</h3>
            @endunless
            @if ($forumTrade)
                @include('front.forum.shop.after-sale-fields')
            @else
            <label>{{ __('front.shop.after_sale') }}
                <select name="type">
                    <option value="refund">{{ __('front.shop.refund') }}</option>
                    <option value="return">{{ __('front.shop.return_goods') }}</option>
                </select>
            </label>
            @endif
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
        @if ($foldActions)
        </details>
        @endif
    @endif
    @if ($order->status?->value === 'delivered')
        @foreach ($order->orderItems as $item)
            @if ($foldActions)
            <details class="jf-m-fold jf-m-account-orderfold">
                <summary>{{ __('front.shop.review') }} · {{ \App\Support\ShopCatalog::productName($item->product?->slug ?? '', $item->product_name) }}</summary>
            @endif
            <form method="post" action="{{ route('front.shop.order.review', ['number' => $order->number]) }}" class="jf-mall-form">
                @csrf
                <input type="hidden" name="product_id" value="{{ $item->product_id }}">
                @unless ($foldActions)
                <h3>{{ __('front.shop.review') }} · {{ \App\Support\ShopCatalog::productName($item->product?->slug ?? '', $item->product_name) }}</h3>
                @endunless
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
            @if ($foldActions)
            </details>
            @endif
        @endforeach
    @endif
@endif
@if ($order->relationLoaded('afterSales') && $order->afterSales->isNotEmpty())
    <h3>{{ __('front.shop.after_sale') }}</h3>
    <ul>
        @foreach ($order->afterSales as $sale)
            <li>{{ $sale->number }} · {{ $sale->type }} · {{ $sale->status }} · {{ $sale->reason }}@if ($forumTrade && $sale->orderItem) · {{ $sale->orderItem->product_name }}@endif</li>
            @if ($canAct && $sale->status === 'pending')
                <form method="post" action="{{ route('front.shop.order.after_sale.cancel', ['number' => $order->number, 'id' => $sale->id]) }}">
                    @csrf
                    <button class="jf-mall-btn--text" type="submit">{{ __('front.shop.after_sale_cancel') }}</button>
                </form>
            @endif
            @if ($canAct && $sale->type === 'return' && in_array($sale->status, ['approved', 'returning'], true))
                <form method="post" action="{{ route('front.shop.order.after_sale.return', ['number' => $order->number]) }}" class="jf-mall-form">
                    @csrf
                    <input type="hidden" name="after_sale_id" value="{{ $sale->id }}">
                    <label>{{ __('front.shop.express') }}<input type="text" name="return_express_company" value="{{ $sale->return_express_company }}" required maxlength="80"></label>
                    <label>{{ __('front.shop.return_express_no') }}<input type="text" name="return_express_no" value="{{ $sale->return_express_no }}" required maxlength="80"></label>
                    <button class="jf-mall-btn" type="submit">{{ __('front.shop.return_sent') }}</button>
                </form>
            @endif
        @endforeach
    </ul>
@endif
