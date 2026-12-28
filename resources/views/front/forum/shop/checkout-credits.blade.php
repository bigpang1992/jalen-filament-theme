<section class="jf-mall-block">
    <h2>{{ __('front.forum.credits') }}</h2>
    <form method="get" action="{{ route('front.shop.checkout') }}" class="jf-mall-form jf-mall-form--wide jf-mall-offer">
        <div class="jf-mall-offer-row">
            <label>{{ __('front.forum.use_credits') }}<input type="number" name="forum_credits" value="{{ $quote['forum_credits_used'] }}" min="0" max="{{ $forumCredits }}"></label>
            <button class="jf-mall-btn" type="submit">{{ __('front.shop.apply_discount') }}</button>
        </div>
        <p class="jf-mall-muted">
            {{ __('front.forum.credit_redeem_rule', ['rate' => \App\Support\Forum\ForumSettings::int('credit_redeem_rate'), 'percent' => \App\Support\Forum\ForumSettings::int('credit_redeem_max_percent')]) }}
            · {{ __('front.forum.credits') }} {{ $forumCredits }}
        </p>
        <input type="hidden" name="coupon_code" value="{{ $couponNow }}">
        <input type="hidden" name="points" value="{{ $pointsNow }}">
        <input type="hidden" name="delivery_type" value="{{ $deliveryNow }}">
    </form>
</section>
