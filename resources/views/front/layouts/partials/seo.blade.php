@php
    use App\Support\FrontJsonLd;
    use App\Support\FrontLocale;
    use App\Support\FrontSeo;

    $pageTitle = trim(($title ?? '').' · '.$siteName, ' ·');
    $metaDescription = $description ?? __('front.meta.default_description');
    $metaKeywords = isset($keywords) ? trim((string) $keywords) : '';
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
    $twitterSiteHandle = FrontSeo::twitterHandle($twitterSite ?? null);
    $robots = FrontSeo::robots($robots ?? null);
    $ogLocale = FrontSeo::ogLocale($locale);
    $seoSiteUrl = rtrim(url('/'), '/');
    if (! isset($jsonLd) || ! is_array($jsonLd)) {
        $websiteNode = [
            '@type' => 'WebSite',
            '@id' => $seoSiteUrl.'#website',
            'name' => $siteName,
            'url' => url('/'),
            'publisher' => ['@id' => FrontJsonLd::organizationId($seoSiteUrl)],
            'inLanguage' => array_map(
                static fn (string $code): string => FrontLocale::htmlLang($code),
                FrontLocale::publicCodes()
            ),
        ];
        if (! empty($searchUrlTemplate)) {
            $websiteNode['potentialAction'] = [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => (string) $searchUrlTemplate,
                ],
                'query-input' => 'required name=search_term_string',
            ];
        }
        $organizationNode = [
            '@type' => 'Organization',
            '@id' => FrontJsonLd::organizationId($seoSiteUrl),
            'name' => $siteName,
            'url' => url('/'),
            'logo' => [
                '@type' => 'ImageObject',
                'url' => url($siteLogo),
            ],
        ];
        if (! empty($socialUrls) && is_array($socialUrls)) {
            $organizationNode['sameAs'] = array_values(array_filter(
                $socialUrls,
                static fn (mixed $value): bool => is_string($value) && str_starts_with(trim($value), 'http')
            ));
            if ($organizationNode['sameAs'] === []) {
                unset($organizationNode['sameAs']);
            }
        }
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@graph' => [$websiteNode, $organizationNode],
        ];
    }
@endphp
    <meta name="description" content="{{ $metaDescription }}">
@if ($metaKeywords !== '')
    <meta name="keywords" content="{{ $metaKeywords }}">
@endif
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
@if ($ogType === 'article' && isset($articleMeta) && is_array($articleMeta))
    @foreach (['published_time' => 'article:published_time', 'modified_time' => 'article:modified_time', 'author' => 'article:author'] as $key => $property)
        @if (! empty($articleMeta[$key]))
            <meta property="{{ $property }}" content="{{ $articleMeta[$key] }}">
        @endif
    @endforeach
@endif
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:alt" content="{{ $pageTitle }}">
    <meta name="twitter:card" content="{{ $twitterCard }}">
@if ($twitterSiteHandle !== null)
    <meta name="twitter:site" content="{{ $twitterSiteHandle }}">
@endif
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <meta name="twitter:image:alt" content="{{ $pageTitle }}">
    <script type="application/ld+json">{!! json_encode($jsonLd, FrontJsonLd::JSON_FLAGS) !!}</script>
