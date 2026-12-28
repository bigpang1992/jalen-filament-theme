@php
    use App\Support\FrontLocale;
    use App\Support\FrontSeo;

    $pageTitle = trim(($title ?? '').' · '.$siteName, ' ·');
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
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
