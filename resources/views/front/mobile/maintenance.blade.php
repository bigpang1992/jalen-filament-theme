@php
    use App\Support\FrontLocale;

    $locale = FrontLocale::normalize(app()->getLocale());
@endphp
<!DOCTYPE html>
<html lang="{{ FrontLocale::htmlLang($locale) }}" dir="{{ FrontLocale::isRtl($locale) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ __('jalen-filament-theme::foundation.site.maintenance_title') }} · {{ $siteName }}</title>
    <x-favicons />
    <link rel="stylesheet" href="{{ asset('css/front-mobile.css') }}">
</head>
<body class="jf-m-body jf-m-skin-{{ \App\Support\Mobile\MobileAssets::skin() }} jf-m-focus" data-jf-view="mobile" data-jf-page="maintenance">
<main class="jf-m-maintenance" id="jf-main">
    <img src="{{ $siteLogo }}" alt="" width="64" height="64">
    <p class="jf-m-kicker">{{ $siteName }}</p>
    <h1>{{ __('jalen-filament-theme::foundation.site.maintenance_title') }}</h1>
    <p>{{ $message }}</p>
</main>
</body>
</html>
