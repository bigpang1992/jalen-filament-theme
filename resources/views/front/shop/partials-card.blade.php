@php
    $name = \App\Support\ShopCatalog::productName($product->slug, $product->name);
    $excerpt = \App\Support\ShopCatalog::productExcerpt($product->slug, strip_tags((string) $product->description));
    $showPrice = $price ?? $product->price;
@endphp
<article class="jf-mall-card">
    <a href="{{ route('front.cms.products.show', ['slug' => $product->slug]) }}">
        <img src="{{ \App\Support\ShopPlaceholder::product($product) }}" alt="">
        <h3>{{ $name }}</h3>
        <p>{{ \Illuminate\Support\Str::limit($excerpt, 42) }}</p>
        <p class="jf-mall-price">
            <strong>¥{{ number_format((float) $showPrice, 2) }}</strong>
            @if ($product->old_price)
                <s>¥{{ number_format((float) $product->old_price, 2) }}</s>
            @endif
        </p>
    </a>
</article>
