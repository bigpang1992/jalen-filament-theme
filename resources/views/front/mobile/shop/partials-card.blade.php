@php
    $name = \App\Support\ShopCatalog::productName($product->slug, $product->name);
    $showPrice = $price ?? $product->price;
@endphp
<article class="jf-m-product">
    <a href="{{ route('front.cms.products.show', ['slug' => $product->slug]) }}">
        <div class="jf-m-product__media"><img src="{{ \App\Support\ShopPlaceholder::product($product) }}" alt="" loading="lazy" decoding="async" width="320" height="320"></div>
        <div class="jf-m-product__body">
            <h3>{{ $name }}</h3>
            <x-m::price :value="$showPrice" :old="$product->old_price" />
            <p class="jf-m-product__meta">{{ __('front.shop.sold') }} {{ (int) $product->sales_count }}</p>
        </div>
    </a>
</article>
