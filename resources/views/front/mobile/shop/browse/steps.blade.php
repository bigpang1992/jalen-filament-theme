<ol class="jf-m-shop-steps">
    @foreach ([__('front.shop.cart'), __('front.shop.checkout'), $stepLast ?? __('front.shop.place_order')] as $index => $label)
        <li class="{{ $index === $step ? 'is-current' : ($index < $step ? 'is-done' : '') }}" @if ($index === $step) aria-current="step" @endif>
            <span class="jf-m-shop-steps__dot" aria-hidden="true">{{ $index + 1 }}</span>
            <span>{{ $label }}</span>
        </li>
    @endforeach
</ol>
