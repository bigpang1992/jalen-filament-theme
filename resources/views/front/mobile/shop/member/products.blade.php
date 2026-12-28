@if ($shelf->isEmpty())
    <x-m::empty :message="$shelfEmpty">
        <x-m::button variant="primary" :href="route('front.cms.products')">{{ __('front.shop.shop_now') }}</x-m::button>
    </x-m::empty>
@else
    <div class="jf-m-grid">
        @foreach ($shelf as $product)
            @include('front.mobile.shop.partials-card', ['product' => $product])
        @endforeach
    </div>
@endif
