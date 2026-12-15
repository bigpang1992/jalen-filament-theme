@php
    $name = filled($brandName) ? (string) $brandName : 'Jalen Admin';
    $tagline = filled($brandTagline ?? null) ? (string) $brandTagline : '管理后台';
    $initial = mb_strtoupper(mb_substr($name, 0, 1));
    $logo = filled($brandLogo ?? null) ? (string) $brandLogo : null;
    if (blank($logo) && is_file(public_path('images/jalen-logo.svg'))) {
        $logo = asset('images/jalen-logo.svg');
    }
    $illustSrc = is_file(public_path('images/admin-login/login_left.png'))
        ? asset('images/admin-login/login_left.png')
        : null;
@endphp

{{-- 仿 Geeker-Admin：左侧插画区（MIT https://github.com/HalseySpicy/Geeker-Admin） --}}
<aside class="jalen-login-hero" data-jalen-auth-brand aria-hidden="false">
    @if ($illustSrc)
        <img
            class="jalen-login-illust"
            src="{{ $illustSrc }}"
            alt=""
            width="640"
            height="480"
            decoding="async"
        >
    @else
        <div class="jalen-login-illust" role="img" aria-label="">
            <svg class="jalen-login-illust__svg" viewBox="0 0 640 480" xmlns="http://www.w3.org/2000/svg" focusable="false">
                <defs>
                    <linearGradient id="jalenLoginBg" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0%" stop-color="#1b2433"/>
                        <stop offset="100%" stop-color="#2a3550"/>
                    </linearGradient>
                    <linearGradient id="jalenLoginAccent" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0%" stop-color="#7887e2"/>
                        <stop offset="100%" stop-color="#5c6bc6"/>
                    </linearGradient>
                </defs>
                <rect width="640" height="480" fill="url(#jalenLoginBg)"/>
                <circle cx="520" cy="70" r="90" fill="#5c6bc6" opacity="0.18"/>
                <circle cx="80" cy="420" r="120" fill="#7887e2" opacity="0.12"/>
                <rect x="96" y="96" width="280" height="180" rx="18" fill="#ffffff" opacity="0.08"/>
                <rect x="120" y="124" width="140" height="14" rx="7" fill="url(#jalenLoginAccent)" opacity="0.9"/>
                <rect x="120" y="156" width="210" height="10" rx="5" fill="#ffffff" opacity="0.28"/>
                <rect x="120" y="178" width="180" height="10" rx="5" fill="#ffffff" opacity="0.18"/>
                <rect x="120" y="210" width="88" height="36" rx="10" fill="url(#jalenLoginAccent)"/>
                <rect x="400" y="150" width="140" height="220" rx="18" fill="#ffffff" opacity="0.07"/>
                <rect x="424" y="178" width="92" height="92" rx="16" fill="url(#jalenLoginAccent)" opacity="0.85"/>
                <rect x="424" y="290" width="92" height="10" rx="5" fill="#ffffff" opacity="0.28"/>
                <rect x="424" y="312" width="64" height="10" rx="5" fill="#ffffff" opacity="0.16"/>
            </svg>
        </div>
    @endif

    <div class="jalen-login-hero-mobile-brand">
        <div class="jalen-auth-brand-mark{{ $logo ? ' has-logo' : '' }}">
            @if ($logo)
                <img
                    src="{{ $logo }}"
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
