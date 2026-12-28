@php
    $cardCategory = $cardCategory ?? $cardProduct->category;
    $cardHeading = $cardHeading ?? 'h3';
@endphp
<a class="jf-m-cms-product" href="{{ route('front.cms.products.show', ['slug' => $cardProduct->slug]) }}">
    <img src="{{ \App\Support\OfficialPlaceholder::productCover($cardProduct->cover, $cardCategory?->slug, $cardProduct->slug) }}" alt="" loading="lazy" decoding="async">
    <div class="jf-m-cms-product__body">
        @if (($showCategory ?? false) && $cardCategory)
            <p class="jf-m-kicker">{{ $cardCategory->t('title') }}</p>
        @endif
        <{{ $cardHeading }}>{{ $cardProduct->t('title') }}</{{ $cardHeading }}>
        <p class="jf-m-cms-clamp">{{ $cardProduct->t('excerpt') }}</p>
        @if ($showMore ?? false)
            <span class="jf-m-link jf-m-cms-more">{{ __('front.cms.view_detail') }}</span>
        @endif
    </div>
</a>
