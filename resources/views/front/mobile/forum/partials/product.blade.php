@php $kind = \App\Support\Shop\ShopDigital::kindOf($product); @endphp
<a class="jf-m-fproduct" href="{{ route('front.cms.products.show', ['slug' => $product->slug]) }}">
    <img src="{{ \App\Support\ShopPlaceholder::product($product) }}" alt="" loading="lazy" decoding="async" width="72" height="72">
    <span class="jf-m-fproduct__body">
        <span class="jf-m-fproduct__name">{{ \App\Support\ShopCatalog::productName($product->slug, $product->name) }}</span>
        <span class="jf-m-fproduct__price">
            <strong>@money($product->price)</strong>
            @if ($kind->isDigital())<span class="jf-m-badge">{{ __('front.forum.kind_'.$kind->value) }}</span>@endif
        </span>
    </span>
</a>
