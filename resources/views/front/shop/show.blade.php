@extends('front.layouts.app')

@php
    $name = \App\Support\ShopCatalog::productName($product->slug, $product->name);
    $excerpt = \App\Support\ShopCatalog::productExcerpt($product->slug, strip_tags((string) $product->description));
    $title = $name;
    $description = $excerpt;
    $category = $product->productCategories->first();
    $catalogBody = app()->getLocale() !== 'zh_CN' && \App\Support\ShopCatalog::hasProduct($product->slug);
    $skus = $product->skus->where('is_visible', true);
    $displayPrice = $seckill?->price ?? ($skus->first()?->price ?? $product->price);
    $displayStock = $seckill?->qty ?? ($skus->isNotEmpty() ? $skus->sum('qty') : $product->qty);
@endphp

@section('content')
@include('front.shop.partials-flash')
<article class="jf-container jf-mall-detail">
    <div class="jf-mall-detail__media">
        <img src="{{ \App\Support\ShopPlaceholder::product($product) }}" alt="">
    </div>
    <div class="jf-mall-detail__copy">
        <p class="jf-mall-kicker">
            @if ($category)
                <a href="{{ route('front.cms.products', ['category' => $category->slug]) }}">{{ \App\Support\ShopCatalog::categoryName($category->slug, $category->name) }}</a>
            @endif
        </p>
        <h1>{{ $name }}</h1>
        <p>{{ $excerpt }}</p>
        @if ($seckill)
            <p class="jf-mall-tag">{{ __('front.shop.seckill') }} · {{ __('front.shop.seckill_price') }}</p>
        @endif
        <p class="jf-mall-price">
            <strong>¥{{ number_format((float) $displayPrice, 2) }}</strong>
            @if ($product->old_price)
                <s>¥{{ number_format((float) $product->old_price, 2) }}</s>
            @endif
        </p>
        <p>{{ __('front.shop.stock') }}：{{ (int) $displayStock }}</p>
        @if ($product->group_enabled)
            <p>{{ __('front.shop.group') }}：{{ (int) $product->group_size }} {{ __('front.shop.group_people') }} · ¥{{ number_format((float) ($product->group_price ?: $product->price), 2) }}</p>
        @endif
        <form method="post" action="{{ route('front.shop.cart.add') }}" class="jf-mall-buy">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            @if ($seckill)
                <input type="hidden" name="seckill_id" value="{{ $seckill->id }}">
            @endif
            @if ($skus->isNotEmpty())
                <label>{{ __('front.shop.specs') }}
                    <select name="sku_id" required>
                        <option value="">{{ __('front.shop.pick_sku') }}</option>
                        @foreach ($skus as $sku)
                            <option value="{{ $sku->id }}">{{ $sku->specs_label }} · ¥{{ number_format((float) $sku->price, 2) }} · {{ __('front.shop.stock') }} {{ $sku->qty }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <label>{{ __('front.shop.qty') }}
                <input type="number" name="qty" value="1" min="1" max="99">
            </label>
            <button class="jf-mall-btn" type="submit">{{ $seckill ? __('front.shop.seckill_buy') : __('front.shop.add_cart') }}</button>
            @if ($product->group_enabled && ! $seckill)
                <button class="jf-mall-btn jf-mall-btn--ghost" type="submit" name="start_group" value="1">{{ __('front.shop.start_group') }}</button>
            @endif
        </form>
        <form method="post" action="{{ route('front.shop.favorite') }}" class="jf-mall-buy">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <button type="submit">{{ $favorited ? __('front.shop.unfavorite') : __('front.shop.favorite') }}</button>
        </form>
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
        <div class="jf-mall-body">
            @if ($catalogBody)
                <p>{{ $excerpt }}</p>
            @else
                {!! $product->description !!}
            @endif
        </div>
        <section class="jf-mall-reviews">
            <h2>{{ __('front.shop.reviews') }}</h2>
            @forelse ($reviews as $review)
                <article>
                    <p>{{ str_repeat('★', (int) ($review->rating ?: 5)) }} · {{ $review->customer?->name }}</p>
                    <p>{{ $review->content }}</p>
                </article>
            @empty
                <p>{{ __('front.shop.reviews_empty') }}</p>
            @endforelse
        </section>
    </div>
</article>
@if ($related->isNotEmpty())
    <section class="jf-container jf-mall-floor">
        <h2>{{ __('front.shop.related') }}</h2>
        <div class="jf-mall-grid">
            @foreach ($related as $item)
                @include('front.shop.partials-card', ['product' => $item])
            @endforeach
        </div>
    </section>
@endif
@endsection
