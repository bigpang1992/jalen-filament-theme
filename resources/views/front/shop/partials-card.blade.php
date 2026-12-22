@php
    $name = \App\Support\ShopCatalog::productName($product->slug, $product->name);
    $showPrice = $price ?? $product->price;
@endphp
<article class="jf-mall-card">
    <a href="{{ route('front.cms.products.show', ['slug' => $product->slug]) }}">
        <img src="{{ \App\Support\ShopPlaceholder::product($product) }}" alt="" loading="lazy" decoding="async">
        <div class="jf-mall-card__body">
            <h3>{{ $name }}</h3>
            <p class="jf-mall-price">
                <strong>@money($showPrice)</strong>
                @if ($product->old_price)
                    <s>@money($product->old_price)</s>
                @endif
            </p>
            <p class="jf-mall-card__meta">{{ __('front.shop.sold') }} {{ (int) $product->sales_count }}</p>
        </div>
    </a>
</article>
