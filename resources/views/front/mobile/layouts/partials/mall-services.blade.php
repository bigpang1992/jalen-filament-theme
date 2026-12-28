<details class="jf-m-services" @if (request()->routeIs('front.home')) open @endif>
    <summary>{{ __('front_mobile.services') }}<x-m::icon name="down" /></summary>
    <div class="jf-m-services__grid">
        @foreach (['promo', 'care', 'ship', 'return'] as $service)
            <article>
                <strong>{{ __('front.shop.service_'.$service) }}</strong>
                <p>{{ __('front.shop.service_'.$service.'_text') }}</p>
            </article>
        @endforeach
    </div>
</details>
