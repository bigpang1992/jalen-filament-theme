@php
    $name = filled($brandName) ? (string) $brandName : 'Jalen Admin';
    $tagline = filled($brandTagline ?? null) ? (string) $brandTagline : '管理后台';
    $initial = mb_strtoupper(mb_substr($name, 0, 1));
@endphp

{{-- 仿 Geeker-Admin：左侧插画区（MIT https://github.com/HalseySpicy/Geeker-Admin） --}}
<aside class="jalen-login-hero" data-jalen-auth-brand aria-hidden="false">
    <img
        class="jalen-login-illust"
        src="{{ asset('images/admin-login/login_left.png') }}"
        alt=""
        width="640"
        height="480"
        decoding="async"
    >

    <div class="jalen-login-hero-mobile-brand">
        <div class="jalen-auth-brand-mark{{ $brandLogo ? ' has-logo' : '' }}">
            @if ($brandLogo)
                <img
                    src="{{ $brandLogo }}"
                    alt=""
                    class="jalen-auth-brand-logo"
                    style="height: {{ $brandLogoHeight ?? '2rem' }}; width: auto;"
                >
            @else
                <span class="jalen-auth-brand-glyph">{{ $initial }}</span>
            @endif
        </div>
        <div class="jalen-login-hero-brand-text">
            <div class="jalen-auth-brand-name">{{ $name }}</div>
            <div class="jalen-auth-brand-tagline">{{ $tagline }}</div>
        </div>
    </div>
</aside>
