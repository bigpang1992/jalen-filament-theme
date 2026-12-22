@php
    use App\Support\FrontLocale;
    use App\Support\FrontSeo;

    $pageTitle = trim(($title ?? '').' · '.$siteName, ' ·');
    $locale = FrontLocale::normalize(app()->getLocale());
    $isRtl = FrontLocale::isRtl($locale);
    $metaDescription = $description ?? __('front.meta.default_description');
    $canonical = FrontSeo::canonical($canonical ?? null);
    $hasPageImage = isset($ogImage) && filled($ogImage);
    if ($hasPageImage) {
        $ogImage = (str_starts_with((string) $ogImage, 'http://') || str_starts_with((string) $ogImage, 'https://'))
            ? (string) $ogImage
            : url($ogImage);
    } else {
        $ogImage = url($siteLogo);
    }
    $ogType = $ogType ?? 'website';
    $twitterCard = $twitterCard ?? ($hasPageImage ? 'summary_large_image' : 'summary');
    $robots = FrontSeo::robots($robots ?? null);
    $ogLocale = FrontSeo::ogLocale($locale);
    $corpUi = \App\Support\FrontSkin::usesCorpUi();
    $mallUi = \App\Support\FrontSkin::usesMallUi();
    $skinSlug = \App\Support\FrontSkin::currentSlug();
    $needSiteCss = \App\Support\AppModules::enabled('cms')
        || \App\Support\AppModules::enabled('landing')
        || filled($skinSlug)
        || request()->routeIs('front.templates.*');
    $needTemplatesCss = request()->routeIs('front.templates.*')
        || \App\Support\SiteKind::is(\App\Support\SiteKind::LANDING)
        || (filled($skinSlug) && ! $corpUi && ! $mallUi);
    $cartCount = (int) ($cartCount ?? 0);
    $navItems = \App\Support\FrontNav::items();
    $contactUrl = \App\Support\AppModules::enabled('cms') ? route('front.cms.contact') : null;
    $navHasContact = $contactUrl !== null && collect($navItems)->contains(
        static fn (array $item): bool => ($item['url'] ?? '') === $contactUrl
    );
    $navUrls = array_values(array_filter(array_map(
        static fn (array $item): string => (string) ($item['url'] ?? ''),
        $navItems
    )));
    $navHasUrl = static fn (string $url): bool => in_array($url, $navUrls, true);
    $productsIndexUrl = \App\Support\AppModules::enabled('cms') || \App\Support\SiteKind::is(\App\Support\SiteKind::SHOP)
        ? route('front.cms.products')
        : null;
    $navHalf = $corpUi ? min(4, count($navItems)) : (int) ceil(max(count($navItems), 1) / 2);
    $navLeft = $corpUi ? array_slice($navItems, 0, $navHalf) : [];
    $navRight = $corpUi ? array_slice($navItems, $navHalf) : [];
    $corpProfile = $corpUi ? \App\Models\Cms\CmsProfile::current() : null;
    $corpSite = $corpUi ? \Jalen\FilamentTheme\Foundation\Models\SiteSetting::current() : null;
    $mallSite = $mallUi ? \Jalen\FilamentTheme\Foundation\Models\SiteSetting::current() : null;
    if (! isset($jsonLd) || ! is_array($jsonLd)) {
    $jsonLd = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                'name' => $siteName,
                'url' => url('/'),
                'logo' => url($siteLogo),
            ],
            [
                '@type' => 'WebSite',
                'name' => $siteName,
                'url' => url('/'),
                'inLanguage' => array_map(
                    static fn (string $code): string => FrontLocale::htmlLang($code),
                    FrontLocale::publicCodes()
                ),
            ],
        ],
    ];
    }
@endphp
<!DOCTYPE html>
<html lang="{{ FrontLocale::htmlLang($locale) }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="{{ $robots }}">
    <title>{{ $pageTitle }}</title>
    <link rel="canonical" href="{{ $canonical }}">
    @foreach (FrontLocale::publicCodes() as $code)
        <link rel="alternate" hreflang="{{ FrontLocale::htmlLang($code) }}" href="{{ FrontLocale::switchUrl($code) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ FrontLocale::switchUrl(FrontLocale::defaultCode()) }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:locale" content="{{ $ogLocale }}">
    @foreach (FrontSeo::ogLocaleAlternates($locale) as $altLocale)
        <meta property="og:locale:alternate" content="{{ $altLocale }}">
    @endforeach
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="{{ $twitterCard }}">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    <x-favicons />
    <link rel="preload" href="{{ asset('css/front.css') }}" as="style">
    <link rel="preload" href="{{ $siteLogo }}" as="image">
    <link rel="stylesheet" href="{{ asset('css/front.css') }}">
    @if ($needSiteCss)
        <link rel="stylesheet" href="{{ asset('css/front-site.css') }}">
    @endif
    @if ($needTemplatesCss)
        <link rel="stylesheet" href="{{ asset('css/front-templates.css') }}">
    @endif
    @if ($corpUi)
        <link rel="preload" href="{{ asset('css/front-corp.css') }}" as="style">
        <link rel="stylesheet" href="{{ asset('css/front-corp.css') }}">
    @endif
    @if ($mallUi)
        <link rel="preload" href="{{ asset('css/front-mall.css') }}" as="style">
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
                <div class="jf-mall-top__meta">
                    <span>{{ __('front.shop.welcome') }}</span>
                    @if (filled($mallSite?->phone))
                        <span>{{ $mallSite->phone }}</span>
                    @endif
                </div>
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
                    <a href="{{ \App\Support\ShopMember::check() ? route('front.shop.account') : route('front.shop.login') }}">{{ __('front.shop.account') }}</a>
                    <a href="{{ route('front.shop.help') }}">{{ __('front.shop.help') }}</a>
                    @if (! \App\Support\SiteKind::isDeliverable())
                        <a href="{{ url('/'.$adminPath) }}">{{ __('front.nav.admin') }}</a>
                    @endif
                    @if (FrontLocale::showSwitcher())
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
                            @foreach (FrontLocale::switcherOptions() as $code => $label)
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
                    @endif
                </nav>
            </div>
        </div>
        <div class="jf-container jf-mall-head">
            <a class="jf-brand" href="{{ FrontLocale::homeUrl() }}">
                <img class="jf-brand__mark" src="{{ $siteLogo }}" alt="" width="44" height="44">
                <span class="jf-brand__name">{{ $siteName }}</span>
            </a>
            <form class="jf-mall-search" method="get" action="{{ route('front.cms.search') }}" role="search">
                <label class="jf-skip" for="jf-mall-q">{{ __('front.cms.search') }}</label>
                <input id="jf-mall-q" type="search" name="q" value="{{ request('q') }}" maxlength="80" placeholder="{{ __('front.shop.search_placeholder') }}">
                <button type="submit">{{ __('front.cms.search_submit') }}</button>
            </form>
            <div class="jf-mall-tools">
                <a class="jf-mall-tool" href="{{ \App\Support\ShopMember::check() ? route('front.shop.favorites') : route('front.shop.login') }}">{{ __('front.shop.favorites') }}</a>
                <a class="jf-mall-tool" href="{{ \App\Support\ShopMember::check() ? route('front.shop.account') : route('front.shop.login') }}">{{ __('front.shop.account') }}</a>
                <a class="jf-mall-cart" href="{{ route('front.shop.cart') }}">{{ __('front.shop.cart') }} ({{ $cartCount }})</a>
            </div>
        </div>
        <nav class="jf-mall-nav" aria-label="{{ __('front.nav.main') }}">
            <div class="jf-container jf-mall-nav__inner">
                <a class="jf-mall-nav__all {{ request()->routeIs('front.cms.products') && ! request()->filled('category') && ! request()->filled('sort') ? 'is-active' : '' }}" href="{{ route('front.cms.products') }}">{{ __('front.shop.all_categories') }}</a>
                @foreach ($navItems as $item)
                    @continue(($item['url'] ?? '') === $productsIndexUrl)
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
            <a class="jf-brand" href="{{ FrontLocale::homeUrl() }}">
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
                @if (FrontLocale::showSwitcher())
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
                        @foreach (FrontLocale::switcherOptions() as $code => $label)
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
                @endif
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
            <a class="jf-brand" href="{{ FrontLocale::homeUrl() }}">
                <img class="jf-brand__mark" src="{{ $siteLogo }}" alt="" width="44" height="44">
                <span class="jf-brand__name">{{ $siteName }}</span>
            </a>
            <div class="jf-header__tools">
                <nav class="jf-nav" aria-label="{{ __('front.nav.main') }}">
                    @foreach ($navItems as $item)
                        <a class="jf-nav__link {{ ! empty($item['active']) ? 'is-active' : '' }}" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                    @endforeach
                    @if (! \App\Support\SiteKind::isDeliverable())
                        <a class="jf-nav__cta" href="{{ url('/'.$adminPath) }}">{{ __('front.nav.admin') }}</a>
                    @elseif (\App\Support\AppModules::enabled('cms') && ! $navHasContact)
                        <a class="jf-nav__cta" href="{{ $contactUrl }}">{{ __('front.cms.contact') }}</a>
                    @endif
                </nav>
                @if (\App\Support\AppModules::enabled('cms'))
                    <form class="jf-nav-search" method="get" action="{{ route('front.cms.search') }}" role="search">
                        <label class="jf-skip" for="jf-header-q">{{ __('front.cms.search') }}</label>
                        <input id="jf-header-q" type="search" name="q" value="{{ request('q') }}" maxlength="80" placeholder="{{ __('front.cms.search_placeholder') }}">
                        <button type="submit">{{ __('front.cms.search_submit') }}</button>
                    </form>
                @endif
                @if (FrontLocale::showSwitcher())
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
                        @foreach (FrontLocale::switcherOptions() as $code => $label)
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
                @endif
            </div>
        </div>
    @endif
</header>

<main class="jf-main" id="jf-main">
    @if ($mallUi && ! request()->routeIs('front.home'))
        <nav class="jf-container jf-mall-crumb" aria-label="{{ __('front.nav.home') }}">
            <a href="{{ FrontLocale::homeUrl() }}">{{ __('front.nav.home') }}</a>
            <span aria-hidden="true">/</span>
            <span>{{ $title ?? __('front.shop.all_products') }}</span>
        </nav>
    @endif
    @yield('content')
    @if ($mallUi)
        <section class="jf-container jf-mall-services" aria-label="{{ __('front.shop.help') }}">
            <article>
                <strong>{{ __('front.shop.service_promo') }}</strong>
                <p>{{ __('front.shop.service_promo_text') }}</p>
            </article>
            <article>
                <strong>{{ __('front.shop.service_care') }}</strong>
                <p>{{ __('front.shop.service_care_text') }}</p>
            </article>
            <article>
                <strong>{{ __('front.shop.service_ship') }}</strong>
                <p>{{ __('front.shop.service_ship_text') }}</p>
            </article>
            <article>
                <strong>{{ __('front.shop.service_return') }}</strong>
                <p>{{ __('front.shop.service_return_text') }}</p>
            </article>
        </section>
    @endif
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
                    @if ($mallUi)
                        <div class="jf-mall-foot-contact">
                            @if (filled($mallSite?->email))
                                <span>{{ $mallSite->email }}</span>
                            @endif
                            @if (filled($mallSite?->phone))
                                <span>{{ $mallSite->phone }}</span>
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
                        <p class="jf-footer__heading">{{ \App\Support\AppModules::enabled('cms') && $navHasUrl(route('front.cms.products')) ? __('front.cms.search') : __('front.cms.products') }}</p>
                        @if (\App\Support\AppModules::enabled('cms'))
                            @unless ($navHasUrl(route('front.cms.products')))
                                <a href="{{ route('front.cms.products') }}">{{ __('front.cms.products') }}</a>
                            @endunless
                            @unless ($navHasUrl(route('front.cms.page', ['slug' => 'sustainability'])))
                                <a href="{{ route('front.cms.page', ['slug' => 'sustainability']) }}">{{ __('front.cms.sustainability') }}</a>
                            @endunless
                            @unless ($navHasUrl(route('front.cms.news')))
                                <a href="{{ route('front.cms.news') }}">{{ __('front.cms.news') }}</a>
                            @endunless
                            @unless ($navHasUrl(route('front.cms.page', ['slug' => 'careers'])))
                                <a href="{{ route('front.cms.page', ['slug' => 'careers']) }}">{{ __('front.cms.careers') }}</a>
                            @endunless
                            @unless ($navHasContact)
                                <a href="{{ route('front.cms.contact') }}">{{ __('front.cms.contact') }}</a>
                            @endunless
                            <a href="{{ route('front.cms.search') }}">{{ __('front.cms.search') }}</a>
                        @elseif (\App\Support\SiteKind::is(\App\Support\SiteKind::SHOP))
                            @unless ($navHasUrl(route('front.cms.products')))
                                <a href="{{ route('front.cms.products') }}">{{ __('front.shop.all_products') }}</a>
                            @endunless
                            @unless ($navHasUrl(route('front.shop.brands')))
                                <a href="{{ route('front.shop.brands') }}">{{ __('front.shop.brands') }}</a>
                            @endunless
                            <a href="{{ route('front.shop.cart') }}">{{ __('front.shop.cart') }}</a>
                            @unless ($navHasUrl(route('front.shop.seckills')))
                                <a href="{{ route('front.shop.seckills') }}">{{ __('front.shop.seckill') }}</a>
                            @endunless
                            <a href="{{ route('front.shop.orders') }}">{{ __('front.shop.orders') }}</a>
                            <a href="{{ \App\Support\ShopMember::check() ? route('front.shop.account') : route('front.shop.login') }}">{{ __('front.shop.account') }}</a>
                            <a href="{{ route('front.cms.page', ['slug' => 'about']) }}">{{ __('front.shop.about') }}</a>
                            <a href="{{ route('front.cms.page', ['slug' => 'shipping']) }}">{{ __('front.shop.shipping_info') }}</a>
                            <a href="{{ route('front.cms.page', ['slug' => 'privacy']) }}">{{ __('front.shop.privacy') }}</a>
                            <a href="{{ route('front.cms.page', ['slug' => 'terms']) }}">{{ __('front.shop.terms') }}</a>
                            @unless ($navHasUrl(route('front.shop.help')))
                                <a href="{{ route('front.shop.help') }}">{{ __('front.shop.help') }}</a>
                            @endunless
                        @endif
                    </div>
                @endif
                @if (! \App\Support\SiteKind::isDeliverable())
                    <div class="jf-footer__col">
                        <p class="jf-footer__heading">{{ __('front.nav.admin') }}</p>
                        <a href="{{ url('/'.$adminPath) }}">{{ __('front.nav.admin') }}</a>
                    </div>
                @endif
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
