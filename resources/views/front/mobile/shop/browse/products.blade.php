@php
    $gridItems = $gridItems ?? collect();
    $gridGroup = $gridGroup ?? false;
@endphp
@if ($gridItems->isEmpty())
    @unless ($gridQuiet ?? false)
        <x-m::empty :message="__('front.shop.empty')" />
    @endunless
@elseif ($gridRail ?? false)
    <x-m::carousel class="jf-m-carousel--half jf-m-shop-rail" :label="$gridLabel ?? null">
        @foreach ($gridItems as $item)
            @include('front.mobile.shop.partials-card', ['product' => $item, 'price' => $gridGroup ? ($item->group_price ?: $item->price) : null])
        @endforeach
    </x-m::carousel>
@else
    <div class="jf-m-grid">
        @foreach ($gridItems as $item)
            @include('front.mobile.shop.partials-card', ['product' => $item, 'price' => $gridGroup ? ($item->group_price ?: $item->price) : null])
        @endforeach
    </div>
@endif
