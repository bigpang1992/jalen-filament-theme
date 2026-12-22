@php
    $custom = null;
    try {
        $custom = \Jalen\FilamentTheme\Foundation\Models\SiteSetting::current()->faviconUrl();
    } catch (\Throwable) {
        $custom = null;
    }
    $favicon = static function (string $relative): string {
        $absolute = public_path($relative);
        $url = asset($relative);

        return is_file($absolute) ? $url.'?v='.filemtime($absolute) : $url;
    };
@endphp
@if (filled($custom))
<link rel="icon" href="{{ $custom }}">
@else
<link rel="icon" href="{{ $favicon('favicon-32x32.png') }}" type="image/png" sizes="32x32">
<link rel="icon" href="{{ $favicon('favicon.svg') }}" type="image/svg+xml">
<link rel="icon" href="{{ $favicon('favicon.ico') }}" sizes="any">
@endif
