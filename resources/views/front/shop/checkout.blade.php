@extends('front.layouts.app')

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-checkout" data-jf-checkout>
    <ol class="jf-mall-steps">
        <li>{{ __('front.shop.cart') }}</li>
        <li class="is-current">{{ __('front.shop.checkout') }}</li>
        <li>{{ __('front.shop.place_order') }}</li>
    </ol>
    <div class="jf-mall-checkout__layout">
        <div class="jf-mall-checkout__main">
            <section class="jf-mall-block">
                <h2>{{ __('front.shop.goods') }}</h2>
                <ul class="jf-mall-lines">
                    @foreach ($lines as $line)
                        <li>
                            <img src="{{ \App\Support\ShopPlaceholder::product($line['product']) }}" alt="" loading="lazy" decoding="async">
                            <div>
                                <strong>{{ \App\Support\ShopCatalog::productName($line['product']->slug, $line['product']->name) }}</strong>
                                @if ($line['specs_label'])
                                    <div class="jf-mall-muted">{{ \App\Support\ShopCatalog::display($line['specs_label']) }}</div>
                                @endif
                                <div class="jf-mall-muted">× {{ $line['qty'] }}</div>
                            </div>
                            <span class="jf-mall-price"><strong>@money($line['line'])</strong></span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="jf-mall-block">
                <h2>{{ __('front.shop.coupon') }}</h2>
                <form method="get" action="{{ route('front.shop.checkout') }}" class="jf-mall-form jf-mall-form--wide jf-mall-offer">
                    <div class="jf-mall-offer-row">
                        <label>{{ __('front.shop.coupon_code') }}<input type="text" name="coupon_code" value="{{ $rejectedCoupon ?? $couponNow }}" maxlength="40"></label>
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
                    <form method="get" action="{{ route('front.shop.checkout') }}" class="jf-mall-form jf-mall-form--wide jf-mall-offer">
                        <div class="jf-mall-offer-row">
                            <label>{{ __('front.shop.use_points') }}<input type="number" name="points" value="{{ $pointsNow }}" min="0" max="{{ (int) $member->points }}"></label>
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

            @if ($digital)
            <section class="jf-mall-block">
                <h2>{{ __('front.shop.delivery') }}</h2>
                <p class="jf-mall-muted">{{ __('front.forum.digital_delivery') }}</p>
            </section>
            @else
            <section class="jf-mall-block">
                <h2>{{ __('front.shop.delivery') }}</h2>
                @if ($hasDigital)
                    <p class="jf-mall-muted">{{ __('forum_commerce.mixed_hint') }}</p>
                @endif
                <form method="get" action="{{ route('front.shop.checkout') }}" class="jf-mall-choice" id="jf-mall-delivery">
                    <label><input type="radio" name="delivery_type" value="express" @checked($deliveryNow === 'express') onchange="this.form.submit()"> {{ __('front.shop.delivery_express') }}</label>
                    @if (($stores ?? collect())->isNotEmpty())
                        <label><input type="radio" name="delivery_type" value="pickup" @checked($deliveryNow === 'pickup') onchange="this.form.submit()"> {{ __('front.shop.delivery_pickup') }}</label>
                    @endif
                    <input type="hidden" name="coupon_code" value="{{ $couponNow }}">
                    @if ($member)
                        <input type="hidden" name="points" value="{{ $pointsNow }}">
                    @endif
                    <noscript>
                        <button class="jf-mall-btn" type="submit">{{ __('front.shop.apply_discount') }}</button>
                    </noscript>
                </form>
            </section>
            @endif

            <form method="post" action="{{ route('front.shop.checkout.place') }}" class="jf-mall-checkout__main" id="jf-mall-place">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey ?? '' }}">
                @unless ($digital)
                <input type="hidden" name="delivery_type" value="{{ $deliveryNow }}">
                @if ($deliveryNow === 'pickup' && ($stores ?? collect())->isNotEmpty())
                    <section class="jf-mall-block">
                        <h2>{{ __('front.shop.pickup_store') }}</h2>
                        <div class="jf-mall-form jf-mall-form--wide">
                            <label>{{ __('front.shop.pickup_store') }}
                                <select name="pickup_store_id" required>
                                    <option value="">{{ __('front.shop.pickup_need_store') }}</option>
                                    @foreach ($stores as $store)
                                        <option value="{{ $store->id }}" @selected((string) old('pickup_store_id') === (string) $store->id)>
                                            {{ \App\Support\ShopCatalog::display($store->name) }} · {{ \App\Support\ShopCatalog::display($store->city) }} {{ \App\Support\ShopCatalog::display($store->address) }} · {{ $store->hours }}
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                    </section>
                @endif

                @include('front.shop.partials-checkout-address')
                @endunless

                <section class="jf-mall-block">
                    <h2>{{ __('front.shop.pay_method') }}</h2>
                    <fieldset class="jf-mall-choice">
                        <legend class="jf-skip">{{ __('front.shop.pay_method') }}</legend>
                        @unless ($hasDigital)
                        <label><input type="radio" name="payment_method" value="cash_on_delivery" @checked($payNow === 'cash_on_delivery')> {{ __('front.shop.cod') }}</label>
                        @endunless
                        @if ($channels !== null)
                        @foreach ($channels as $channelName => $channel)
                            <label><input type="radio" name="payment_method" value="{{ $channelName }}" @checked($payNow === $channelName)> {{ $channel->label() }}@if ($channel instanceof \App\Support\Shop\Payment\WalletChannel && $member) · @money($member->balance)@endif</label>
                        @endforeach
                        @if ($hasDigital && $channels === [])
                            <p class="jf-mall-muted">{{ __('forum_commerce.no_channel') }}</p>
                        @endif
                        @else
                        <label><input type="radio" name="payment_method" value="demo_online" @checked($payNow === 'demo_online')> {{ __('front.shop.pay_demo') }}</label>
                        @if ($member)
                            <label><input type="radio" name="payment_method" value="wallet" @checked(old('payment_method') === 'wallet')> {{ __('front.shop.pay_wallet') }} · @money($member->balance)</label>
                        @endif
                        @endif
                    </fieldset>
                </section>

                <section class="jf-mall-block">
                    <h2>{{ __('front.shop.invoice') }}</h2>
                    <fieldset class="jf-mall-choice" data-jf-invoice>
                        <legend class="jf-skip">{{ __('front.shop.invoice') }}</legend>
                        <label><input type="radio" name="invoice_type" value="none" @checked(old('invoice_type', 'none') === 'none')> {{ __('front.shop.invoice_none') }}</label>
                        <label><input type="radio" name="invoice_type" value="personal" @checked(old('invoice_type') === 'personal')> {{ __('front.shop.invoice_personal') }}</label>
                        <label><input type="radio" name="invoice_type" value="company" @checked(old('invoice_type') === 'company')> {{ __('front.shop.invoice_company') }}</label>
                        <div class="jf-mall-form jf-mall-form--wide" data-jf-invoice-fields>
                            <label data-jf-invoice-title>{{ __('front.shop.invoice_title') }}<input type="text" name="invoice_title" value="{{ old('invoice_title') }}" maxlength="120"></label>
                            <label data-jf-invoice-tax>{{ __('front.shop.invoice_tax') }}<input type="text" name="invoice_tax_no" value="{{ old('invoice_tax_no') }}" maxlength="40"></label>
                        </div>
                    </fieldset>
                </section>

                <input type="hidden" name="coupon_code" value="{{ $quote['coupon_code'] ?: session('shop_coupon') }}">
                <input type="hidden" name="points" value="{{ $quote['points_used'] }}">
                @if ($forumCredits !== null)
                    <input type="hidden" name="forum_credits" value="{{ $quote['forum_credits_used'] }}">
                @endif
            </form>
        </div>

        <aside class="jf-mall-checkout__side">
            <h2>{{ __('front.shop.payable') }}</h2>
            <div class="jf-mall-quote">
                <div><span>{{ __('front.shop.subtotal') }}</span><span>@money($quote['subtotal'])</span></div>
                <div><span>{{ __('front.shop.coupon') }}</span><span>-@money($quote['coupon'])</span></div>
                <div><span>{{ __('front.shop.points') }}</span><span>-@money($quote['points'])</span></div>
                @if ($forumCredits !== null)
                    <div><span>{{ __('front.forum.credits') }}</span><span>-@money($quote['forum_credits'])</span></div>
                @endif
                @if (($quote['tax'] ?? 0) > 0)
                    <div><span>{{ __('front.shop.tax') }}</span><span>@money($quote['tax'])</span></div>
                @endif
                <div><span>{{ __('front.shop.shipping') }}</span><span>@money($quote['shipping'])</span></div>
            </div>
            <p class="jf-mall-checkout__total"><span>{{ __('front.shop.payable') }}</span><strong>@money($quote['payable'])</strong></p>
            <button class="jf-mall-btn" type="submit" form="jf-mall-place">{{ __('front.shop.place_order') }}</button>
        </aside>
    </div>
</section>
@endsection
