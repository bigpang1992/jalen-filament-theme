<a class="jf-forum-product" href="{{ route('front.cms.products.show', ['slug' => $product->slug]) }}">
    <img src="{{ \App\Support\ShopPlaceholder::product($product) }}" alt="" loading="lazy" decoding="async">
    <span class="jf-forum-product__body">
        <span class="jf-forum-product__name">{{ \App\Support\ShopCatalog::productName($product->slug, $product->name) }}</span>
        <span class="jf-forum-product__price">
            @money($product->price)
            @php $kind = \App\Support\Shop\ShopDigital::kindOf($product); @endphp
            @if ($kind->isDigital())<span class="jf-forum-tag">{{ __('front.forum.kind_'.$kind->value) }}</span>@endif
        </span>
    </span>
</a>
