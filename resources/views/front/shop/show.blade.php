@extends('front.layouts.app')

@php
    $name = \App\Support\ShopCatalog::productName($product->slug, $product->name);
    $excerpt = \App\Support\ShopCatalog::productExcerpt($product->slug, strip_tags((string) $product->description));
    $title = app()->getLocale() === 'zh_CN' ? ($product->seo_title ?: $name) : $name;
    $description = app()->getLocale() === 'zh_CN' ? ($product->seo_description ?: $excerpt) : $excerpt;
    $category = $product->productCategories->first();
    $catalogBody = app()->getLocale() !== 'zh_CN' && \App\Support\ShopCatalog::hasProduct($product->slug);
    $skus = $product->skus->where('is_visible', true);
    $basePrice = $seckill?->price ?? ($skus->first()?->price ?? $product->price);
    $memberPrice = (! $seckill && \App\Support\ShopMember::check() && $product->member_price) ? min((float) $basePrice, (float) $product->member_price) : null;
    $displayPrice = $memberPrice ?? $basePrice;
    $displayStock = $seckill?->qty ?? ($skus->isNotEmpty() ? $skus->sum('qty') : $product->qty);
    $mainImage = ($gallery[0] ?? null) ?: \App\Support\ShopPlaceholder::product($product);
    $ogImage = $mainImage;
    $ogType = 'product';
    $jsonLd = \App\Support\FrontJsonLd::product(
        $name,
        (string) $excerpt,
        url()->current(),
        $mainImage,
        (float) $displayPrice,
        \App\Support\ShopMoney::code(),
        $product->sku ? (string) $product->sku : null,
        (int) $displayStock > 0,
    );
@endphp

@section('content')
@include('front.shop.partials-flash')
<article class="jf-container jf-mall-detail">
    <div class="jf-mall-detail__media">
        <div class="jf-mall-detail__stage">
            <img id="jf-mall-detail-main" class="jf-mall-detail__main" src="{{ $mainImage }}" alt="{{ $name }}" fetchpriority="high" decoding="async" width="720" height="720">
        </div>
        @if (count($gallery) > 1)
            <div class="jf-mall-gallery" role="tablist" aria-label="{{ $name }}">
                @foreach ($gallery as $index => $image)
                    <button type="button" class="jf-mall-gallery__thumb{{ $index === 0 ? ' is-active' : '' }}" role="tab" data-image="{{ $image }}" aria-selected="{{ $index === 0 ? 'true' : 'false' }}" aria-label="{{ $name }} · {{ $index + 1 }}/{{ count($gallery) }}">
                        <img src="{{ $image }}" alt="" loading="{{ $index === 0 ? 'eager' : 'lazy' }}" decoding="async" width="76" height="76">
                    </button>
                @endforeach
            </div>
        @endif
    </div>
    <div class="jf-mall-detail__copy">
        <p class="jf-mall-kicker">
            @if ($category)
                <a href="{{ route('front.cms.products', ['category' => $category->slug]) }}">{{ \App\Support\ShopCatalog::categoryName($category->slug, $category->name) }}</a>
            @endif
        </p>
        <h1>{{ $name }}</h1>
        <p class="jf-mall-detail__lead">{{ $excerpt }}</p>
        @if ($seckill)
            <p><span class="jf-mall-tag">{{ __('front.shop.seckill') }} · {{ __('front.shop.seckill_price') }}</span></p>
        @endif
        <p class="jf-mall-price">
            <strong>@money($displayPrice)</strong>
            @if ($product->old_price)
                <s>@money($product->old_price)</s>
            @endif
        </p>
        @if ($product->member_price)
            <p><span class="jf-mall-tag">{{ __('front.shop.member_price') }} @money($product->member_price)</span></p>
        @endif
        @if (($coupons ?? collect())->isNotEmpty())
            <p>
                {{ __('front.shop.coupon_center') }}
                @foreach ($coupons as $coupon)
                    <span class="jf-mall-tag">{{ \App\Support\ShopCatalog::display($coupon->name) }}</span>
                @endforeach
                <a href="{{ route('front.shop.coupon_center') }}">{{ __('front.shop.claim_coupon') }}</a>
            </p>
        @endif
        <div class="jf-mall-meta">
            <span>{{ __('front.shop.stock') }}: {{ (int) $displayStock }}</span>
            <span>{{ __('front.shop.sold') }} {{ (int) $product->sales_count }}</span>
            @if ($product->brand)
                <span>{{ __('front.shop.brand') }}: <a href="{{ route('front.shop.brand', ['slug' => $product->brand->slug]) }}">{{ \App\Support\ShopCatalog::brandName($product->brand->slug, $product->brand->name) }}</a></span>
            @endif
            @if ($product->sku)
                <span>SKU: {{ $product->sku }}</span>
            @endif
        </div>
        @if ($product->group_enabled)
            <p>{{ __('front.shop.group') }}: {{ (int) $product->group_size }} {{ __('front.shop.group_people') }} · @money($product->group_price ?: $product->price)</p>
        @endif
        <div class="jf-mall-purchase">
            <form id="jf-mall-buy-form" method="post" action="{{ route('front.shop.cart.add') }}" class="jf-mall-buy jf-mall-buy--fields">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                @if ($seckill)
                    <input type="hidden" name="seckill_id" value="{{ $seckill->id }}">
                @endif
                @if ($skus->isNotEmpty())
                    <label class="jf-mall-buy__spec">{{ __('front.shop.specs') }}
                        <select name="sku_id" required>
                            <option value="">{{ __('front.shop.pick_sku') }}</option>
                            @foreach ($skus as $sku)
                                <option value="{{ $sku->id }}">{{ \App\Support\ShopCatalog::display($sku->specs_label) }} · @money($sku->price) · {{ __('front.shop.stock') }} {{ $sku->qty }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
            </form>
            <div class="jf-mall-buy__actions">
                <label class="jf-mall-buy__qty">
                    <span class="jf-mall-buy__qty-text">{{ __('front.shop.qty') }}</span>
                    <input form="jf-mall-buy-form" type="number" name="qty" value="1" min="1" max="99" aria-label="{{ __('front.shop.qty') }}">
                </label>
                <div class="jf-mall-buy__btns">
                    <button form="jf-mall-buy-form" class="jf-mall-btn jf-mall-btn--ghost" type="submit">{{ $seckill ? __('front.shop.seckill_buy') : __('front.shop.add_cart') }}</button>
                    @unless ($seckill)
                        <button form="jf-mall-buy-form" class="jf-mall-btn" type="submit" name="buy_now" value="1">{{ __('front.shop.buy_now') }}</button>
                    @endunless
                    @if ($product->group_enabled && ! $seckill)
                        <button form="jf-mall-buy-form" class="jf-mall-btn jf-mall-btn--ghost" type="submit" name="start_group" value="1">{{ __('front.shop.start_group') }}</button>
                    @endif
                </div>
                <form method="post" action="{{ route('front.shop.favorite') }}" class="jf-mall-buy__fav">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <button class="jf-mall-btn jf-mall-btn--text{{ $favorited ? ' is-active' : '' }}" type="submit" aria-pressed="{{ $favorited ? 'true' : 'false' }}">
                        <span class="jf-mall-buy__fav-icon" aria-hidden="true">{{ $favorited ? '♥' : '♡' }}</span>
                        <span>{{ $favorited ? __('front.shop.unfavorite') : __('front.shop.favorite') }}</span>
                    </button>
                </form>
            </div>
        </div>
        @if ($openGroups->isNotEmpty())
            <div class="jf-mall-groups">
                <h2>{{ __('front.shop.open_groups') }}</h2>
                <ul>
                    @foreach ($openGroups as $group)
                        <li>
                            <a href="{{ route('front.shop.group', ['number' => $group->number]) }}">{{ $group->number }}</a>
                            · {{ $group->members()->count() }}/{{ $group->need_size }}
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</article>
<section class="jf-container jf-mall-floor jf-mall-panel">
    <div class="jf-mall-floor__head">
        <h2>{{ __('front.shop.details') }}</h2>
    </div>
    <div class="jf-mall-body">
        @if ($catalogBody)
            <p>{{ $excerpt }}</p>
        @else
            {!! $product->description !!}
        @endif
    </div>
    @php
        $attrs = ($product->productAttributes ?? collect())->filter(fn ($row) => $row->attribute && $row->attribute->is_visible);
    @endphp
    @if ($attrs->isNotEmpty())
        <section class="jf-mall-attrs">
            <h2>{{ __('front.shop.attributes') }}</h2>
            <table class="jf-mall-table">
                <tbody>
                    @foreach ($attrs as $row)
                        <tr>
                            <th>{{ \App\Support\ShopCatalog::display($row->attribute->name) }}</th>
                            <td>{{ \App\Support\ShopCatalog::display($row->value) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif
    <section class="jf-mall-reviews">
        <h2>{{ __('front.shop.reviews') }}</h2>
        @forelse ($reviews as $review)
            <article>
                <p>{{ str_repeat('★', (int) ($review->rating ?: 5)) }} · {{ $review->customer?->name }}</p>
                <p>{{ \App\Support\ShopCatalog::display($review->content) }}</p>
            </article>
        @empty
            <p class="jf-mall-muted">{{ __('front.shop.reviews_empty') }}</p>
        @endforelse
    </section>
</section>
@if (($recent ?? collect())->isNotEmpty())
    <section class="jf-container jf-mall-floor">
        <div class="jf-mall-floor__head">
            <h2>{{ __('front.shop.history') }}</h2>
        </div>
        <div class="jf-mall-grid">
            @foreach ($recent as $item)
                @include('front.shop.partials-card', ['product' => $item])
            @endforeach
        </div>
    </section>
@endif
@if ($related->isNotEmpty())
    <section class="jf-container jf-mall-floor">
        <div class="jf-mall-floor__head">
            <h2>{{ __('front.shop.related') }}</h2>
        </div>
        <div class="jf-mall-grid">
            @foreach ($related as $item)
                @include('front.shop.partials-card', ['product' => $item])
            @endforeach
        </div>
    </section>
@endif
@endsection

@if (count($gallery) > 1)
    @push('scripts')
        <script>
            (function () {
                var main = document.getElementById('jf-mall-detail-main');
                var gallery = document.querySelector('.jf-mall-detail__media .jf-mall-gallery');
                if (!main || !gallery) {
                    return;
                }
                gallery.addEventListener('click', function (event) {
                    var thumb = event.target.closest('.jf-mall-gallery__thumb');
                    if (!thumb) {
                        return;
                    }
                    var src = thumb.getAttribute('data-image');
                    if (!src || main.getAttribute('src') === src) {
                        return;
                    }
                    main.setAttribute('src', src);
                    gallery.querySelectorAll('.jf-mall-gallery__thumb').forEach(function (button) {
                        var active = button === thumb;
                        button.classList.toggle('is-active', active);
                        button.setAttribute('aria-selected', active ? 'true' : 'false');
                    });
                });
            })();
        </script>
    @endpush
@endif
