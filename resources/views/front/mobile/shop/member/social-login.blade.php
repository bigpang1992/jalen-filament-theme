@php
    $socialProviders = \App\Support\Shop\SocialAuthService::enabledProviders();
@endphp
@if ($socialProviders !== [])
    <div class="jf-m-social-auth">
        <p class="jf-m-social-auth__title">{{ __('front.shop.social_continue') }}</p>
        <div class="jf-m-social-auth__list">
            @foreach ($socialProviders as $provider)
                <x-m::button variant="soft" block :href="route('front.shop.social.redirect', ['provider' => $provider['key']])">
                    {{ $provider['label'] }}
                </x-m::button>
            @endforeach
        </div>
    </div>
@endif
