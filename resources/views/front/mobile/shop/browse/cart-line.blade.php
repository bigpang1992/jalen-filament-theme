@php
    use App\Support\Shop\ShopDigital;
    use App\Support\ShopCatalog;

    $item = $line['product'];
    $itemName = ShopCatalog::productName($item->slug, $item->name);
    $itemUrl = ShopDigital::url($item);
@endphp
<li class="jf-m-card jf-m-shop-cartline">
    <label class="jf-m-shop-cartline__pick">
        <input form="jf-mall-cart-select" type="checkbox" name="keys[]" value="{{ $line['key'] }}" @checked($line['selected']) aria-label="{{ __('front.shop.select') }} {{ $itemName }}">
    </label>
    <div class="jf-m-shop-cartline__main">
        <div class="jf-m-shop-goods">
            <a href="{{ $itemUrl }}" tabindex="-1" aria-hidden="true"><img src="{{ \App\Support\ShopPlaceholder::product($item) }}" alt="" loading="lazy" decoding="async" width="88" height="88"></a>
            <div class="jf-m-shop-goods__body">
                <a class="jf-m-shop-goods__name" href="{{ $itemUrl }}">{{ $itemName }}</a>
                @if ($line['specs_label'])
                    <p class="jf-m-muted">{{ ShopCatalog::display($line['specs_label']) }}</p>
                @endif
                <div class="jf-m-shop-tags">
                    @if (ShopDigital::isDigital($item))
                        <x-m::badge>{{ __('front.forum.kind_'.ShopDigital::kindOf($item)->value) }}</x-m::badge>
                    @endif
                    @if ($line['seckill'])
                        <x-m::badge tone="err">{{ __('front.shop.seckill') }}</x-m::badge>
                    @endif
                    @if ($line['group_id'])
                        <x-m::badge tone="warn">{{ __('front.shop.group') }}</x-m::badge>
                    @endif
                </div>
                <p class="jf-m-muted">{{ __('front.shop.price') }} @money($line['price'])</p>
            </div>
        </div>
        <form method="post" action="{{ route('front.shop.cart.update') }}" class="jf-m-shop-cartqty">
            @csrf
            <input type="hidden" name="key" value="{{ $line['key'] }}">
            <div class="jf-m-shop-stepper" data-jf-m-stepper>
                <button type="button" data-jf-m-step="-1" aria-label="{{ __('front_mobile_shop.qty_minus') }}" hidden>−</button>
                <input type="number" name="qty" value="{{ $line['qty'] }}" min="0" max="99" inputmode="numeric" aria-label="{{ __('front.shop.qty') }}">
                <button type="button" data-jf-m-step="1" aria-label="{{ __('front_mobile_shop.qty_plus') }}" hidden>+</button>
            </div>
            <x-m::button size="sm">{{ __('front.shop.update') }}</x-m::button>
        </form>
        <p class="jf-m-shop-cartline__sum"><span class="jf-m-muted">{{ __('front.shop.line_total') }}</span> <x-m::price :value="$line['line']" /></p>
    </div>
</li>
