@php
    use App\Support\FrontLocale;

    $locale = FrontLocale::normalize(app()->getLocale());
@endphp
<!DOCTYPE html>
<html lang="{{ FrontLocale::htmlLang($locale) }}" dir="{{ FrontLocale::isRtl($locale) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('jalen-filament-theme::foundation.site.maintenance_title') }} · {{ $siteName }}</title>
    <x-favicons />
    <link rel="stylesheet" href="{{ asset('css/front.css') }}">
</head>
<body class="jf-body">
<main class="jf-main jf-maintenance" id="jf-main">
    <div class="jf-container jf-maintenance__inner">
        <img class="jf-brand__mark" src="{{ $siteLogo }}" alt="" width="56" height="56">
        <h1 class="jf-maintenance__title">{{ __('jalen-filament-theme::foundation.site.maintenance_title') }}</h1>
        <p class="jf-maintenance__text">{{ $message }}</p>
    </div>
</main>
</body>
</html>
