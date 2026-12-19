@php
    use App\Support\FrontLocale;

    $pageTitle = trim(($title ?? '').' · '.$siteName, ' ·');
    $locale = FrontLocale::normalize(app()->getLocale());
    $isRtl = FrontLocale::isRtl($locale);
    $metaDescription = $description ?? __('front.meta.default_description');
    $canonical = url()->current();
    $corpUi = \App\Support\FrontSkin::usesCorpUi();
    $mallUi = \App\Support\FrontSkin::usesMallUi();
    $cartCount = (int) ($cartCount ?? 0);
    $navItems = \App\Support\FrontNav::items();
    $navHalf = $corpUi ? min(4, count($navItems)) : (int) ceil(max(count($navItems), 1) / 2);
    $navLeft = $corpUi ? array_slice($navItems, 0, $navHalf) : [];
    $navRight = $corpUi ? array_slice($navItems, $navHalf) : [];
    $corpProfile = $corpUi ? \App\Models\Cms\CmsProfile::current() : null;
    $corpSite = $corpUi ? \Jalen\FilamentTheme\Foundation\Models\SiteSetting::current() : null;
@endphp
<!DOCTYPE html>
<html lang="{{ FrontLocale::htmlLang($locale) }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $metaDescription }}">
    <title>{{ $pageTitle }}</title>
    <link rel="canonical" href="{{ $canonical }}">
    @foreach (FrontLocale::codes() as $code)
        <link rel="alternate" hreflang="{{ FrontLocale::htmlLang($code) }}" href="{{ FrontLocale::switchUrl($code) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ FrontLocale::switchUrl(FrontLocale::DEFAULT) }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:locale" content="{{ $locale }}">
    <meta property="og:image" content="{{ url($siteLogo) }}">
    <meta name="twitter:card" content="summary">
    <x-favicons />
    <link rel="stylesheet" href="{{ asset('css/front.css') }}">
    @if (\App\Support\AppModules::enabled('cms'))
        <link rel="stylesheet" href="{{ asset('css/front-site.css') }}">
    @endif
    @if (\App\Support\FrontSkin::currentSlug())
        <link rel="stylesheet" href="{{ asset('css/front-templates.css') }}">
        <link rel="stylesheet" href="{{ asset('css/front-site.css') }}">
    @endif
    @if ($corpUi)
        <link rel="stylesheet" href="{{ asset('css/front-corp.css') }}">
    @endif
    @if ($mallUi)
        <link rel="stylesheet" href="{{ asset('css/front-mall.css') }}">
    @endif
    @stack('head')
</head>
<body class="jf-body{{ $corpUi ? ' jf-skin-corp' : '' }}{{ $mallUi ? ' jf-skin-mall' : '' }}">
<a class="jf-skip" href="#jf-main">{{ __('front.nav.skip') }}</a>
@if (filled($announcement ?? null))
    <div class="jf-announce" role="status">
        <div class="jf-container">{{ $announcement }}</div>
    </div>
@endif

<header class="jf-header">
    @if ($mallUi)
        <div class="jf-mall-top">
            <div class="jf-container jf-mall-top__inner">
                <span>{{ __('front.shop.welcome') }}</span>
                <nav>
                    @if (\App\Support\ShopMember::check())
                        <a href="{{ route('front.shop.account') }}">{{ \App\Support\ShopMember::user()?->name }}</a>
                        <form method="post" action="{{ route('front.shop.logout') }}" class="jf-mall-logout">
                            @csrf
                            <button type="submit">{{ __('front.shop.logout') }}</button>
                        </form>
                    @else
                        <a href="{{ route('front.shop.login') }}">{{ __('front.shop.login') }}</a>
                        <a href="{{ route('front.shop.register') }}">{{ __('front.shop.register') }}</a>
                    @endif
                    <a href="{{ route('front.shop.orders') }}">{{ __('front.shop.orders') }}</a>
                    <a href="{{ route('front.shop.help') }}">{{ __('front.shop.help') }}</a>
                    <a href="{{ url('/'.$adminPath) }}">{{ __('front.nav.admin') }}</a>
                </nav>
            </div>
        </div>
        <div class="jf-container jf-mall-head">
            <a class="jf-brand" href="{{ route('front.home') }}">
                <img class="jf-brand__mark" src="{{ $siteLogo }}" alt="" width="44" height="44">
                <span class="jf-brand__name">{{ $siteName }}</span>
            </a>
            <form class="jf-mall-search" method="get" action="{{ route('front.cms.search') }}" role="search">
                <label class="jf-skip" for="jf-mall-q">{{ __('front.cms.search') }}</label>
                <input id="jf-mall-q" type="search" name="q" value="{{ request('q') }}" maxlength="80" placeholder="{{ __('front.shop.search_placeholder') }}">
                <button type="submit">{{ __('front.cms.search_submit') }}</button>
            </form>
            <a class="jf-mall-cart" href="{{ route('front.shop.cart') }}">{{ __('front.shop.cart') }} ({{ $cartCount }})</a>
            <details class="jf-locale" data-jf-locale>
                <summary class="jf-locale__trigger" aria-label="{{ __('front.nav.locale') }}: {{ FrontLocale::label($locale) }}">
                    <span class="jf-locale__short">{{ FrontLocale::short($locale) }}</span>
                </summary>
                <ul class="jf-locale__menu" role="listbox" aria-label="{{ __('front.nav.locale') }}">
                    @foreach (FrontLocale::OPTIONS as $code => $label)
                        <li role="none">
                            @if ($code === $locale)
                                <span class="jf-locale__option is-active" role="option" aria-selected="true">{{ $label }}</span>
                            @else
                                <a class="jf-locale__option" role="option" href="{{ FrontLocale::switchUrl($code) }}" hreflang="{{ FrontLocale::htmlLang($code) }}">{{ $label }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </details>
        </div>
        <nav class="jf-mall-nav" aria-label="{{ __('front.nav.main') }}">
            <div class="jf-container jf-mall-nav__inner">
                <a class="jf-mall-nav__all" href="{{ route('front.cms.products') }}">{{ __('front.shop.all_categories') }}</a>
                @foreach ($navItems as $item)
                    <a class="{{ ! empty($item['active']) ? 'is-active' : '' }}" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                @endforeach
            </div>
        </nav>
    @elseif ($corpUi)
        <div class="jf-container jf-header__inner jf-corp-header__inner">
            <nav class="jf-corp-nav jf-corp-nav--left" aria-label="{{ __('front.nav.main') }}">
                @foreach ($navLeft as $item)
                    <a class="jf-nav__link {{ ! empty($item['active']) ? 'is-active' : '' }}" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                @endforeach
            </nav>
            <a class="jf-brand" href="{{ route('front.home') }}">
                <img class="jf-brand__mark" src="{{ $siteLogo }}" alt="" width="44" height="44">
                <span class="jf-brand__name">{{ $siteName }}</span>
            </a>
            <div class="jf-header__tools">
                <nav class="jf-corp-nav jf-corp-nav--right" aria-label="{{ __('front.nav.main') }}">
                    @foreach ($navRight as $item)
                        <a class="jf-nav__link {{ ! empty($item['active']) ? 'is-active' : '' }}" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                    @endforeach
                </nav>
                @if (\App\Support\AppModules::enabled('cms'))
                    <form class="jf-nav-search" method="get" action="{{ route('front.cms.search') }}" role="search">
                        <label class="jf-skip" for="jf-header-q">{{ __('front.cms.search') }}</label>
                        <input id="jf-header-q" type="search" name="q" value="{{ request('q') }}" maxlength="80" placeholder="{{ __('front.cms.search_placeholder') }}">
                        <button type="submit">{{ __('front.cms.search_submit') }}</button>
                    </form>
                @endif
                <details class="jf-locale" data-jf-locale>
                    <summary class="jf-locale__trigger" aria-label="{{ __('front.nav.locale') }}: {{ FrontLocale::label($locale) }}">
                        <span class="jf-locale__globe" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9"/>
                                <path d="M3 12h18"/>
                                <path d="M12 3a14 14 0 0 1 0 18"/>
                                <path d="M12 3a14 14 0 0 0 0 18"/>
                            </svg>
                        </span>
                        <span class="jf-locale__short">{{ FrontLocale::short($locale) }}</span>
                        <span class="jf-locale__chevron" aria-hidden="true">
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 4.5 6 7.5 9 4.5"/>
                            </svg>
                        </span>
                    </summary>
                    <ul class="jf-locale__menu" role="listbox" aria-label="{{ __('front.nav.locale') }}">
                        @foreach (FrontLocale::OPTIONS as $code => $label)
                            <li role="none">
                                @if ($code === $locale)
                                    <span class="jf-locale__option is-active" role="option" aria-selected="true" aria-current="true">
                                        <span class="jf-locale__code">{{ FrontLocale::short($code) }}</span>
                                        <span class="jf-locale__label">{{ $label }}</span>
                                        <span class="jf-locale__check" aria-hidden="true">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M5 12.5 10 17.5 19 7"/>
                                            </svg>
                                        </span>
                                    </span>
                                @else
                                    <a class="jf-locale__option" role="option" aria-selected="false" href="{{ FrontLocale::switchUrl($code) }}" hreflang="{{ FrontLocale::htmlLang($code) }}">
                                        <span class="jf-locale__code">{{ FrontLocale::short($code) }}</span>
                                        <span class="jf-locale__label">{{ $label }}</span>
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </details>
                <details class="jf-corp-menu">
                    <summary>{{ __('front.nav.main') }}</summary>
                    <div class="jf-corp-menu__panel">
                        @foreach ($navItems as $item)
                            <a class="jf-nav__link {{ ! empty($item['active']) ? 'is-active' : '' }}" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        @endforeach
                    </div>
                </details>
            </div>
        </div>
    @else
        <div class="jf-container jf-header__inner">
            <a class="jf-brand" href="{{ route('front.home') }}">
                <img class="jf-brand__mark" src="{{ $siteLogo }}" alt="" width="44" height="44">
                <span class="jf-brand__name">{{ $siteName }}</span>
            </a>
            <div class="jf-header__tools">
                <nav class="jf-nav" aria-label="{{ __('front.nav.main') }}">
                    @foreach ($navItems as $item)
                        <a class="jf-nav__link {{ ! empty($item['active']) ? 'is-active' : '' }}" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                    @endforeach
                    @if (\App\Support\SiteKind::is(\App\Support\SiteKind::STARTER) || \App\Support\SiteKind::is(\App\Support\SiteKind::SHOP))
                        <a class="jf-nav__cta" href="{{ url('/'.$adminPath) }}">{{ __('front.nav.admin') }}</a>
                    @else
                        <a class="jf-nav__cta" href="{{ route('front.cms.contact') }}">{{ __('front.cms.contact') }}</a>
                    @endif
                </nav>
                @if (\App\Support\AppModules::enabled('cms'))
                    <form class="jf-nav-search" method="get" action="{{ route('front.cms.search') }}" role="search">
                        <label class="jf-skip" for="jf-header-q">{{ __('front.cms.search') }}</label>
                        <input id="jf-header-q" type="search" name="q" value="{{ request('q') }}" maxlength="80" placeholder="{{ __('front.cms.search_placeholder') }}">
                        <button type="submit">{{ __('front.cms.search_submit') }}</button>
                    </form>
                @endif
                <details class="jf-locale" data-jf-locale>
                    <summary class="jf-locale__trigger" aria-label="{{ __('front.nav.locale') }}: {{ FrontLocale::label($locale) }}">
                        <span class="jf-locale__globe" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9"/>
                                <path d="M3 12h18"/>
                                <path d="M12 3a14 14 0 0 1 0 18"/>
                                <path d="M12 3a14 14 0 0 0 0 18"/>
                            </svg>
                        </span>
                        <span class="jf-locale__short">{{ FrontLocale::short($locale) }}</span>
                        <span class="jf-locale__chevron" aria-hidden="true">
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 4.5 6 7.5 9 4.5"/>
                            </svg>
                        </span>
                    </summary>
                    <ul class="jf-locale__menu" role="listbox" aria-label="{{ __('front.nav.locale') }}">
                        @foreach (FrontLocale::OPTIONS as $code => $label)
                            <li role="none">
                                @if ($code === $locale)
                                    <span class="jf-locale__option is-active" role="option" aria-selected="true" aria-current="true">
                                        <span class="jf-locale__code">{{ FrontLocale::short($code) }}</span>
                                        <span class="jf-locale__label">{{ $label }}</span>
                                        <span class="jf-locale__check" aria-hidden="true">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M5 12.5 10 17.5 19 7"/>
                                            </svg>
                                        </span>
                                    </span>
                                @else
                                    <a class="jf-locale__option" role="option" aria-selected="false" href="{{ FrontLocale::switchUrl($code) }}" hreflang="{{ FrontLocale::htmlLang($code) }}">
                                        <span class="jf-locale__code">{{ FrontLocale::short($code) }}</span>
                                        <span class="jf-locale__label">{{ $label }}</span>
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </details>
            </div>
        </div>
    @endif
</header>

<main class="jf-main" id="jf-main">
    @yield('content')
</main>

<footer class="jf-footer">
    <div class="jf-container">
        <div class="jf-footer__top">
            <div class="jf-footer__brand">
                <img class="jf-footer__mark" src="{{ $siteLogo }}" alt="" width="44" height="44">
                <div>
                    <p class="jf-footer__name">{{ $siteName }}</p>
                    <p class="jf-footer__tag">{{ \App\Support\SiteKind::is(\App\Support\SiteKind::STARTER) ? 'Laravel 12 · Filament 5 · Agent-ready Starter' : (\App\Support\SiteKind::is(\App\Support\SiteKind::SHOP) ? __('front.shop.home_lead') : __('front.cms.home_lead')) }}</p>
                    @if ($corpUi)
                        <div class="jf-corp-foot-contact">
                            @if (filled($corpProfile?->t('address')))
                                <span>{{ $corpProfile->t('address') }}</span>
                            @endif
                            @if (filled($corpSite?->email))
                                <span>{{ $corpSite->email }}</span>
                            @endif
                            @if (filled($corpSite?->phone))
                                <span>{{ $corpSite->phone }}</span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
            <nav class="jf-footer__cols" aria-label="{{ __('front.nav.main') }}">
                @if (\App\Support\SiteKind::is(\App\Support\SiteKind::STARTER))
                    <div class="jf-footer__col">
                        <p class="jf-footer__heading">{{ __('front.nav.templates') }}</p>
                        <a href="{{ route('front.templates.index') }}">{{ __('front.nav.templates') }}</a>
                        <a href="{{ route('front.ai') }}">{{ __('front.nav.ai') }}</a>
                    </div>
                    <div class="jf-footer__col">
                        <p class="jf-footer__heading">{{ __('front.nav.docs') }}</p>
                        <a href="{{ route('front.docs') }}">{{ __('front.footer.docs') }}</a>
                        <a href="{{ route('front.about') }}">{{ __('front.nav.about') }}</a>
                    </div>
                @else
                    <div class="jf-footer__col">
                        <p class="jf-footer__heading">{{ __('front.nav.main') }}</p>
                        @foreach ($navItems as $item)
                            <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        @endforeach
                    </div>
                    <div class="jf-footer__col">
                        <p class="jf-footer__heading">{{ __('front.cms.products') }}</p>
                        @if (\App\Support\AppModules::enabled('cms'))
                            <a href="{{ route('front.cms.products') }}">{{ __('front.cms.products') }}</a>
                            <a href="{{ route('front.cms.page', ['slug' => 'sustainability']) }}">{{ __('front.cms.sustainability') }}</a>
                            <a href="{{ route('front.cms.news') }}">{{ __('front.cms.news') }}</a>
                            <a href="{{ route('front.cms.page', ['slug' => 'careers']) }}">{{ __('front.cms.careers') }}</a>
                            <a href="{{ route('front.cms.contact') }}">{{ __('front.cms.contact') }}</a>
                            <a href="{{ route('front.cms.search') }}">{{ __('front.cms.search') }}</a>
                        @elseif (\App\Support\SiteKind::is(\App\Support\SiteKind::SHOP))
                            <a href="{{ route('front.cms.products') }}">{{ __('front.shop.all_products') }}</a>
                            <a href="{{ route('front.shop.cart') }}">{{ __('front.shop.cart') }}</a>
                            <a href="{{ route('front.shop.seckills') }}">{{ __('front.shop.seckill') }}</a>
                            <a href="{{ route('front.shop.orders') }}">{{ __('front.shop.orders') }}</a>
                            <a href="{{ \App\Support\ShopMember::check() ? route('front.shop.account') : route('front.shop.login') }}">{{ __('front.shop.account') }}</a>
                            <a href="{{ route('front.shop.help') }}">{{ __('front.shop.help') }}</a>
                        @endif
                        <a href="{{ route('front.templates.index') }}">{{ __('front.nav.templates') }}</a>
                    </div>
                @endif
                <div class="jf-footer__col">
                    <p class="jf-footer__heading">{{ __('front.nav.admin') }}</p>
                    <a href="{{ url('/'.$adminPath) }}">{{ __('front.nav.admin') }}</a>
                </div>
            </nav>
        </div>
        <div class="jf-footer__bottom">
            <p class="jf-footer__copy">&copy; {{ date('Y') }} · {{ ($corpUi || $mallUi) ? $siteName : __('front.footer.license') }}</p>
        </div>
    </div>
</footer>
<script src="{{ asset('js/front-locale.js') }}" defer></script>
@stack('scripts')
</body>
</html>
