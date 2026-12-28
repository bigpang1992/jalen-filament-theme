<form id="jf-mall-buy-form" method="post" action="{{ route('front.shop.cart.add') }}" class="jf-m-card jf-m-shop-buy">
    @csrf
    <input type="hidden" name="product_id" value="{{ $product->id }}">
    @if ($seckill)
        <input type="hidden" name="seckill_id" value="{{ $seckill->id }}">
    @endif
    {{-- 回车提交时默认加入购物车，避免触发排在前面的拼团按钮 --}}
    <button type="submit" class="jf-skip" tabindex="-1" aria-hidden="true">{{ $seckill ? __('front.shop.seckill_buy') : __('front.shop.add_cart') }}</button>
    @if ($skus->isNotEmpty())
        <fieldset class="jf-m-shop-skus">
            <legend>{{ __('front.shop.specs') }}</legend>
            <p class="jf-m-hint" data-jf-m-sku-hint>{{ __('front.shop.pick_sku') }}</p>
            @foreach ($skus as $sku)
                <label class="jf-m-shop-sku">
                    <input type="radio" name="sku_id" value="{{ $sku->id }}" required>
                    <span class="jf-m-shop-sku__name">{{ \App\Support\ShopCatalog::display($sku->specs_label) }}</span>
                    <span class="jf-m-shop-sku__meta">@money($sku->price) · {{ __('front.shop.stock') }} {{ $sku->qty }}</span>
                </label>
            @endforeach
        </fieldset>
    @endif
    <div class="jf-m-shop-qtyrow">
        <label for="jf-m-shop-qty">{{ __('front.shop.qty') }}</label>
        <div class="jf-m-shop-stepper" data-jf-m-stepper>
            <button type="button" data-jf-m-step="-1" aria-label="{{ __('front_mobile_shop.qty_minus') }}" hidden>−</button>
            <input id="jf-m-shop-qty" type="number" name="qty" value="1" min="1" max="99" inputmode="numeric">
            <button type="button" data-jf-m-step="1" aria-label="{{ __('front_mobile_shop.qty_plus') }}" hidden>+</button>
        </div>
    </div>
</form>
