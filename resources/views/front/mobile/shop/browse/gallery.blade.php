@php
    $slides = count($gallery) > 1 ? array_values($gallery) : [$mainImage];
    $total = count($slides);
@endphp
<div class="jf-m-shop-gallery" data-jf-m-gallery>
    <x-m::carousel class="jf-m-carousel--full jf-m-shop-gallery__track" :label="$name" data-jf-m-gallery-track>
        @foreach ($slides as $index => $image)
            <div class="jf-m-shop-gallery__slide" data-jf-m-gallery-slide>
                <img src="{{ $image }}" alt="{{ $total > 1 ? $name.' · '.($index + 1).'/'.$total : $name }}"
                    @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async" width="720" height="720">
            </div>
        @endforeach
    </x-m::carousel>
    @if ($total > 1)
        <span class="jf-m-shop-gallery__count" dir="ltr" aria-hidden="true"><span data-jf-m-gallery-now>1</span>/{{ $total }}</span>
        <div class="jf-m-shop-gallery__thumbs" role="group" aria-label="{{ __('front_mobile_shop.gallery') }}" data-jf-m-gallery-thumbs hidden>
            @foreach ($slides as $index => $image)
                <button type="button" class="jf-m-shop-gallery__thumb{{ $index === 0 ? ' is-active' : '' }}" data-jf-m-gallery-go="{{ $index }}"
                    aria-pressed="{{ $index === 0 ? 'true' : 'false' }}" aria-label="{{ $name }} · {{ $index + 1 }}/{{ $total }}">
                    <img src="{{ $image }}" alt="" loading="lazy" decoding="async" width="52" height="52">
                </button>
            @endforeach
        </div>
    @endif
</div>
