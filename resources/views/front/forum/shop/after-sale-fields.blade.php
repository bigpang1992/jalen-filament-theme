@php
    $shipped = \App\Support\Shop\ShopAfterSales::isShipped($order);
    $wholeOrder = \App\Support\Shop\ShopAfterSales::canApplyWhole($order);
    $openItems = $order->orderItems->reject(fn ($line): bool => $line->isRefunded());
    $hasDigitalItem = $openItems->contains(fn ($line): bool => $line->kind()->isDigital());
    $hasPhysicalItem = $openItems->contains(fn ($line): bool => ! $line->kind()->isDigital());
    $allocation = \App\Support\Shop\ShopOrderAllocation::for($order);
@endphp
@if ($shipped && ! $wholeOrder)
    <p class="jf-mall-muted">{{ __('forum_commerce.whole_order_blocked') }}</p>
@endif
<label>{{ __('forum_commerce.after_sale_item') }}
    <select name="order_item_id" @required(! $wholeOrder)>
        @if ($wholeOrder)
            <option value="">{{ __('forum_commerce.whole_order') }}</option>
        @endif
        @if ($order->paid_at)
            @foreach ($openItems as $line)
                <option value="{{ $line->id }}" @selected((int) old('order_item_id') === (int) $line->id)>
                    {{ \App\Support\ShopCatalog::productName($line->product?->slug ?? '', $line->product_name ?: $line->product?->name) }} · @money($allocation->refundableOf($line))
                </option>
            @endforeach
        @endif
    </select>
</label>
<label>{{ __('front.shop.after_sale') }}
    <select name="type">
        <option value="refund">{{ __('front.shop.refund') }}</option>
        @if ($shipped && $hasPhysicalItem)
            <option value="return">{{ __('front.shop.return_goods') }}</option>
        @endif
    </select>
</label>
@if ($hasDigitalItem)
    <p class="jf-mall-muted">
        {{ __('forum_commerce.digital_rule', ['policy' => \App\Enums\Shop\DigitalAfterSalePolicy::current()->getLabel()]) }}
        @if (\App\Support\Forum\ForumSettings::int('digital_after_sale_days') > 0)
            {{ __('forum_commerce.digital_rule_days', ['days' => \App\Support\Forum\ForumSettings::int('digital_after_sale_days')]) }}
        @endif
    </p>
@endif
