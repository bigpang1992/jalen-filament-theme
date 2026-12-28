@php
    use App\Support\ShopCatalog;
@endphp
@if ($attrs->isNotEmpty())
    <details class="jf-m-fold" open>
        <summary><h2>{{ __('front.shop.attributes') }}</h2></summary>
        <div class="jf-m-fold__body">
            <dl class="jf-m-kv">
                @foreach ($attrs as $row)
                    <div><dt>{{ ShopCatalog::display($row->attribute->name) }}</dt><dd>{{ ShopCatalog::display($row->value) }}</dd></div>
                @endforeach
            </dl>
        </div>
    </details>
@endif

<x-m::section :title="__('front.shop.reviews')">
    @forelse ($reviews as $review)
        <x-m::card class="jf-m-shop-review">
            <p class="jf-m-between">
                <strong>{{ $forumNames[$review->customer_id] ?? $review->customer?->name }}</strong>
                <span class="jf-m-shop-stars" role="img" aria-label="{{ __('front.shop.rating') }} {{ (int) ($review->rating ?: 5) }}">{{ str_repeat('★', (int) ($review->rating ?: 5)) }}</span>
            </p>
            <p>{{ ShopCatalog::display($review->content) }}</p>
        </x-m::card>
    @empty
        <p class="jf-m-muted">{{ __('front.shop.reviews_empty') }}</p>
    @endforelse
</x-m::section>

<x-m::section :title="__('front.shop.details')">
    <x-m::card as="div">
        @if ($catalogBody)
            <p class="jf-m-prose">{{ $excerpt }}</p>
        @else
            <x-m::rich-text :html="$product->description" />
        @endif
    </x-m::card>
</x-m::section>
