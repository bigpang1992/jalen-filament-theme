<section class="jf-mall-block">
    <h2>{{ __('front.shop.coupon') }}</h2>
    <form method="get" action="{{ route('front.shop.checkout') }}" class="jf-mall-form jf-mall-offer">
        <div class="jf-mall-offer-row">
            <label>{{ __('front.shop.coupon_code') }}<input type="text" name="coupon_code" value="{{ $rejectedCoupon ?? $couponNow }}" maxlength="40" autocomplete="off"></label>
            <button class="jf-mall-btn" type="submit">{{ __('front.shop.apply_discount') }}</button>
        </div>
        @if ($member)
            <input type="hidden" name="points" value="{{ $pointsNow }}">
        @endif
        <input type="hidden" name="delivery_type" value="{{ $deliveryNow }}">
    </form>
</section>

@if ($member)
    <section class="jf-mall-block">
        <h2>{{ __('front.shop.points') }}</h2>
        <form method="get" action="{{ route('front.shop.checkout') }}" class="jf-mall-form jf-mall-offer">
            <div class="jf-mall-offer-row">
                <label>{{ __('front.shop.use_points') }}<input type="number" name="points" value="{{ $pointsNow }}" min="0" max="{{ (int) $member->points }}" inputmode="numeric"></label>
                <button class="jf-mall-btn" type="submit">{{ __('front.shop.apply_discount') }}</button>
            </div>
            <p class="jf-mall-muted">{{ __('front.shop.points_rule') }} · {{ __('front.shop.points') }} {{ (int) $member->points }}</p>
            <input type="hidden" name="coupon_code" value="{{ $couponNow }}">
            <input type="hidden" name="delivery_type" value="{{ $deliveryNow }}">
        </form>
    </section>
@endif

@if ($forumCredits !== null)
    @include('front.forum.shop.checkout-credits')
@endif

<section class="jf-mall-block">
    <h2>{{ __('front.shop.delivery') }}</h2>
    @if ($digital)
        <p class="jf-mall-muted">{{ __('front.forum.digital_delivery') }}</p>
    @else
        @if ($hasDigital)
            <p class="jf-mall-muted">{{ __('forum_commerce.mixed_hint') }}</p>
        @endif
        <form method="get" action="{{ route('front.shop.checkout') }}" class="jf-m-choices" id="jf-mall-delivery" data-jf-m-autosubmit>
            <label><input type="radio" name="delivery_type" value="express" @checked($deliveryNow === 'express')> {{ __('front.shop.delivery_express') }}</label>
            @if (($stores ?? collect())->isNotEmpty())
                <label><input type="radio" name="delivery_type" value="pickup" @checked($deliveryNow === 'pickup')> {{ __('front.shop.delivery_pickup') }}</label>
            @endif
            <input type="hidden" name="coupon_code" value="{{ $couponNow }}">
            @if ($member)
                <input type="hidden" name="points" value="{{ $pointsNow }}">
            @endif
            <noscript>
                <button class="jf-mall-btn" type="submit">{{ __('front.shop.apply_discount') }}</button>
            </noscript>
        </form>
    @endif
</section>
