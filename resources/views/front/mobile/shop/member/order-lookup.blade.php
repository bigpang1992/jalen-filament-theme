<p class="jf-m-muted jf-m-account-lookupnote">{{ __('front.shop.orders_lead') }}</p>
<form method="get" action="{{ route('front.shop.orders') }}" class="jf-m-form">
    <x-m::field :label="__('front.shop.order_no')">
        <input type="text" name="number" value="{{ $number }}" required autocomplete="off" autocapitalize="characters" spellcheck="false" enterkeyhint="next" dir="ltr">
    </x-m::field>
    <x-m::field :label="__('front.cms.phone')">
        <input type="tel" name="phone" value="{{ $phone }}" required autocomplete="tel" inputmode="tel" enterkeyhint="search" dir="ltr">
    </x-m::field>
    <x-m::button variant="primary" block><x-m::icon name="search" size="18" />{{ __('front.shop.lookup') }}</x-m::button>
</form>
