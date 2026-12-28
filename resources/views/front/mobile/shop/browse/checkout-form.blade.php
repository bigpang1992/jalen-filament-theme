@php
    use App\Support\Shop\Payment\WalletChannel;
    use App\Support\ShopCatalog;
@endphp
<form method="post" action="{{ route('front.shop.checkout.place') }}" class="jf-m-shop-place" id="jf-mall-place">
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey ?? '' }}">
    @unless ($digital)
        <input type="hidden" name="delivery_type" value="{{ $deliveryNow }}">
        @if ($deliveryNow === 'pickup' && ($stores ?? collect())->isNotEmpty())
            <section class="jf-mall-block">
                <h2>{{ __('front.shop.pickup_store') }}</h2>
                <div class="jf-mall-form">
                    <label>{{ __('front.shop.pickup_store') }}
                        <select name="pickup_store_id" required>
                            <option value="">{{ __('front.shop.pickup_need_store') }}</option>
                            @foreach ($stores as $store)
                                <option value="{{ $store->id }}" @selected((string) old('pickup_store_id') === (string) $store->id)>
                                    {{ ShopCatalog::display($store->name) }} · {{ ShopCatalog::display($store->city) }} {{ ShopCatalog::display($store->address) }} · {{ $store->hours }}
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
        <fieldset class="jf-m-choices">
            <legend class="jf-skip">{{ __('front.shop.pay_method') }}</legend>
            @unless ($hasDigital)
                <label><input type="radio" name="payment_method" value="cash_on_delivery" @checked($payNow === 'cash_on_delivery')> {{ __('front.shop.cod') }}</label>
            @endunless
            @if ($channels !== null)
                @foreach ($channels as $channelName => $channel)
                    <label><input type="radio" name="payment_method" value="{{ $channelName }}" @checked($payNow === $channelName)> {{ $channel->label() }}@if ($channel instanceof WalletChannel && $member) · @money($member->balance)@endif</label>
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
        <fieldset class="jf-m-choices" data-jf-invoice>
            <legend class="jf-skip">{{ __('front.shop.invoice') }}</legend>
            <label><input type="radio" name="invoice_type" value="none" @checked(old('invoice_type', 'none') === 'none')> {{ __('front.shop.invoice_none') }}</label>
            <label><input type="radio" name="invoice_type" value="personal" @checked(old('invoice_type') === 'personal')> {{ __('front.shop.invoice_personal') }}</label>
            <label><input type="radio" name="invoice_type" value="company" @checked(old('invoice_type') === 'company')> {{ __('front.shop.invoice_company') }}</label>
            <div class="jf-mall-form jf-m-shop-invoice" data-jf-invoice-fields>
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
