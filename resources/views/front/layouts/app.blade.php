@php
    use App\Support\FrontLocale;

    $pageTitle = trim(($title ?? '').' · '.$siteName, ' ·');
    $locale = FrontLocale::normalize(app()->getLocale());
    $isRtl = FrontLocale::isRtl($locale);
@endphp
<!DOCTYPE html>
<html lang="{{ FrontLocale::htmlLang($locale) }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $description ?? __('front.meta.default_description') }}">
    <title>{{ $pageTitle }}</title>
    <link rel="stylesheet" href="{{ asset('css/front.css') }}">
    @stack('head')
</head>
<body class="jf-body">
<a class="jf-skip" href="#jf-main">{{ __('front.nav.skip') }}</a>

<header class="jf-header">
    <div class="jf-container jf-header__inner">
        <a class="jf-brand" href="{{ route('front.home') }}">
            <img class="jf-brand__mark" src="{{ $siteLogo }}" alt="" width="32" height="32">
            <span class="jf-brand__name">{{ $siteName }}</span>
        </a>
        <div class="jf-header__tools">
            <nav class="jf-nav" aria-label="{{ __('front.nav.main') }}">
                <a class="jf-nav__link {{ request()->routeIs('front.home') ? 'is-active' : '' }}" href="{{ route('front.home') }}">{{ __('front.nav.home') }}</a>
                <a class="jf-nav__link {{ request()->routeIs('front.templates.*') ? 'is-active' : '' }}" href="{{ route('front.templates.index') }}">{{ __('front.nav.templates') }}</a>
                <a class="jf-nav__link {{ request()->routeIs('front.ai') ? 'is-active' : '' }}" href="{{ route('front.ai') }}">{{ __('front.nav.ai') }}</a>
                <a class="jf-nav__link {{ request()->routeIs('front.about') ? 'is-active' : '' }}" href="{{ route('front.about') }}">{{ __('front.nav.about') }}</a>
                <a class="jf-nav__link {{ request()->routeIs('front.docs') ? 'is-active' : '' }}" href="{{ route('front.docs') }}">{{ __('front.nav.docs') }}</a>
                <a class="jf-nav__cta" href="{{ url('/'.$adminPath) }}">{{ __('front.nav.admin') }}</a>
            </nav>
            <div class="jf-locale" aria-label="{{ __('front.nav.locale') }}">
                @foreach (FrontLocale::OPTIONS as $code => $label)
                    @if ($code === $locale)
                        <span class="jf-locale__item is-active" aria-current="true">{{ $label }}</span>
                    @else
                        <a class="jf-locale__item" href="{{ FrontLocale::switchUrl($code) }}" hreflang="{{ FrontLocale::htmlLang($code) }}">{{ $label }}</a>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
</header>

<main class="jf-main" id="jf-main">
    @yield('content')
</main>

<footer class="jf-footer">
    <div class="jf-container jf-footer__inner">
        <p class="jf-footer__copy">&copy; {{ date('Y') }} {{ $siteName }}. {{ __('front.footer.license') }}</p>
        <p class="jf-footer__links">
            <a href="{{ route('front.templates.index') }}">{{ __('front.nav.templates') }}</a>
            <span aria-hidden="true">·</span>
            <a href="{{ route('front.ai') }}">{{ __('front.nav.ai') }}</a>
            <span aria-hidden="true">·</span>
            <a href="{{ route('front.docs') }}">{{ __('front.footer.docs') }}</a>
            <span aria-hidden="true">·</span>
            <a href="{{ url('/'.$adminPath) }}">{{ __('front.nav.admin') }}</a>
        </p>
    </div>
</footer>
@stack('scripts')
</body>
</html>
