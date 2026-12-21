@php
    $name = filled($brandName) ? (string) $brandName : 'Jalen';
    $tagline = filled($brandTagline ?? null) ? (string) $brandTagline : __('jalen-filament-theme::foundation.auth.subheading');
    $initial = mb_strtoupper(mb_substr($name, 0, 1));
    $logo = filled($brandLogo ?? null) ? (string) $brandLogo : null;
    if (blank($logo) && is_file(public_path('images/jalen-logo-mark.png'))) {
        $logo = asset('images/jalen-logo-mark.png');
    } elseif (blank($logo) && is_file(public_path('images/jalen-logo.png'))) {
        $logo = asset('images/jalen-logo.png');
    } elseif (blank($logo) && is_file(public_path('images/jalen-logo.svg'))) {
        $logo = asset('images/jalen-logo.svg');
    }
    $illustSrc = is_file(public_path('images/admin-login/login_left.png'))
        ? asset('images/admin-login/login_left.png')
        : null;
@endphp

<aside class="jalen-login-hero" data-jalen-auth-brand data-jalen-login-brand="{{ $name }}" aria-hidden="false">
    <div class="jalen-login-illust-stage has-particles"@if ($illustSrc) data-illust-src="{{ $illustSrc }}"@endif>
        <span class="jalen-login-float jalen-login-float--a" aria-hidden="true"></span>
        <span class="jalen-login-float jalen-login-float--b" aria-hidden="true"></span>
        <span class="jalen-login-float jalen-login-float--c" aria-hidden="true"></span>
        <span class="jalen-login-ring jalen-login-ring--outer" aria-hidden="true"></span>
        <span class="jalen-login-ring jalen-login-ring--inner" aria-hidden="true"></span>
        <canvas class="jalen-login-particles" data-brand="{{ $name }}" aria-hidden="true"></canvas>

        <noscript>
            <style>
                .jalen-login-particles { display: none !important; }
                .jalen-login-illust-stage .jalen-login-illust,
                .jalen-login-illust-stage .jalen-login-float,
                .jalen-login-illust-stage .jalen-login-ring {
                    opacity: 1 !important;
                    visibility: visible !important;
                    display: block !important;
                }
                .jalen-login-illust[hidden] { display: none !important; }
            </style>
            @if ($illustSrc)
                <img
                    class="jalen-login-illust"
                    src="{{ $illustSrc }}"
                    alt=""
                    width="640"
                    height="480"
                    decoding="async"
                >
            @endif
        </noscript>

        @if ($illustSrc)
            <img
                class="jalen-login-illust"
                alt=""
                width="640"
                height="480"
                decoding="async"
                hidden
            >
        @else
            <div class="jalen-login-illust" role="img" aria-label="" hidden>
                <svg class="jalen-login-illust__svg" viewBox="0 0 640 480" xmlns="http://www.w3.org/2000/svg" focusable="false">
                    <defs>
                    <linearGradient id="jalenLoginBg" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0%" stop-color="#221912"/>
                        <stop offset="100%" stop-color="#2E2218"/>
                    </linearGradient>
                    <linearGradient id="jalenLoginAccent" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0%" stop-color="#C9956A"/>
                        <stop offset="100%" stop-color="#9A6438"/>
                    </linearGradient>
                    <linearGradient id="jalenLoginCard" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#ffffff" stop-opacity="0.14"/>
                        <stop offset="100%" stop-color="#ffffff" stop-opacity="0.05"/>
                    </linearGradient>
                    </defs>
                    <rect width="640" height="480" rx="22" fill="url(#jalenLoginBg)"/>
                    <circle class="jalen-svg-pulse" cx="520" cy="78" r="86" fill="#9A6438" opacity="0.22"/>
                    <circle cx="78" cy="410" r="110" fill="#C6A35A" opacity="0.12"/>
                    <g class="jalen-svg-float">
                        <rect x="88" y="92" width="300" height="196" rx="20" fill="url(#jalenLoginCard)" stroke="#ffffff" stroke-opacity="0.08"/>
                        <rect x="112" y="118" width="132" height="12" rx="6" fill="url(#jalenLoginAccent)"/>
                        <rect x="112" y="146" width="220" height="8" rx="4" fill="#ffffff" opacity="0.28"/>
                        <rect x="112" y="166" width="186" height="8" rx="4" fill="#ffffff" opacity="0.14"/>
                        <rect class="jalen-svg-bar" x="112" y="214" width="28" height="42" rx="6" fill="#C9956A" opacity="0.85"/>
                        <rect class="jalen-svg-bar jalen-svg-bar--2" x="150" y="198" width="28" height="58" rx="6" fill="#9A6438" opacity="0.9"/>
                        <rect class="jalen-svg-bar jalen-svg-bar--3" x="188" y="206" width="28" height="50" rx="6" fill="#C6A35A" opacity="0.8"/>
                        <rect class="jalen-svg-bar jalen-svg-bar--4" x="226" y="188" width="28" height="68" rx="6" fill="#6E4324" opacity="0.95"/>
                        <rect x="280" y="220" width="78" height="30" rx="10" fill="url(#jalenLoginAccent)"/>
                    </g>
                    <g class="jalen-svg-float-delay">
                        <rect x="418" y="148" width="148" height="220" rx="20" fill="url(#jalenLoginCard)" stroke="#ffffff" stroke-opacity="0.08"/>
                        <rect x="442" y="176" width="100" height="100" rx="18" fill="url(#jalenLoginAccent)" opacity="0.9"/>
                        <rect x="442" y="296" width="100" height="10" rx="5" fill="#ffffff" opacity="0.28"/>
                        <rect x="442" y="318" width="68" height="10" rx="5" fill="#ffffff" opacity="0.14"/>
                    </g>
                </svg>
            </div>
        @endif
    </div>

    <div class="jalen-login-hero-copy">
        <div class="jalen-auth-brand-name">{{ $name }}</div>
        <div class="jalen-auth-brand-tagline">{{ $tagline }}</div>
    </div>

    <div class="jalen-login-hero-mobile-brand">
        <div class="jalen-auth-brand-mark{{ $logo ? ' has-logo' : '' }}">
            @if ($logo)
                <img
                    src="{{ $logo }}"
                    alt=""
                    class="jalen-auth-brand-logo"
                    style="height: {{ $brandLogoHeight ?? '2.75rem' }}; width: auto;"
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
