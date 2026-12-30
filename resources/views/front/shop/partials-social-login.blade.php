@php
    $socialProviders = \App\Support\Shop\SocialAuthService::enabledProviders();
@endphp
@if ($socialProviders !== [])
    <div class="jf-social-auth">
        <p class="jf-social-auth__title">{{ __('front.shop.social_continue') }}</p>
        <div class="jf-social-auth__list">
            @foreach ($socialProviders as $provider)
                <a class="jf-social-auth__btn" href="{{ route('front.shop.social.redirect', ['provider' => $provider['key']]) }}">
                    {{ $provider['label'] }}
                </a>
            @endforeach
        </div>
    </div>
@endif
