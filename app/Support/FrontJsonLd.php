<?php

namespace App\Support;

/**
 * 内容页与全站结构化数据（JSON-LD）构建器。
 * 子页把返回值赋给布局的 $jsonLd 即可覆盖默认站点图。
 */
final class FrontJsonLd
{
    /**
     * 安全 JSON-LD 编码标志：转义 < > & ' " 防止 </script> 逃逸（XSS）。
     */
    public const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

    /**
     * 全站机构实体 @id（统一无尾斜杠 + #organization，供 author/publisher 对齐）。
     */
    public static function organizationId(?string $siteUrl = null): string
    {
        $base = rtrim($siteUrl ?? url('/'), '/');

        return $base.'#organization';
    }

    /**
     * 构建作者节点：品牌/空作者输出 Organization 并对齐 #organization；
     * 个人作者输出 Person 并补全 url（无独立作者页时指向 aboutUrl）。
     *
     * @return array<string, mixed>
     */
    public static function author(
        ?string $authorName,
        string $siteName,
        ?string $homeUrl = null,
        ?string $aboutUrl = null,
        ?string $siteUrl = null,
    ): array {
        $trimmed = trim((string) $authorName);
        $isBrand = $trimmed === '' || strcasecmp($trimmed, $siteName) === 0;

        if ($isBrand) {
            return [
                '@type' => 'Organization',
                '@id' => self::organizationId($siteUrl),
                'name' => $siteName,
                'url' => $homeUrl ?? url('/'),
            ];
        }

        $person = [
            '@type' => 'Person',
            'name' => $trimmed,
        ];

        $resolvedAbout = $aboutUrl ?? url('/about');
        if ($resolvedAbout !== '') {
            $person['url'] = $resolvedAbout;
        }

        return $person;
    }

    /**
     * @param  string|list<string>|null  $image
     * @return array<string, mixed>
     */
    public static function product(
        string $name,
        string $description,
        string $url,
        string|array|null $image,
        float $price,
        string $currency,
        ?string $sku,
        bool $inStock,
        ?string $brandName = null,
    ): array {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $name,
            'description' => $description,
            'url' => $url,
            'offers' => [
                '@type' => 'Offer',
                'priceCurrency' => $currency,
                'price' => number_format($price, 2, '.', ''),
                'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'url' => $url,
            ],
        ];

        $images = self::normalizeImages($image);
        if ($images !== null) {
            $data['image'] = $images;
        }
        if (filled($sku)) {
            $data['sku'] = $sku;
        }
        if (filled($brandName)) {
            $data['brand'] = [
                '@type' => 'Brand',
                'name' => $brandName,
            ];
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>|null  $author
     * @param  string|list<string>|null  $image
     * @return array<string, mixed>
     */
    public static function article(
        string $headline,
        string $description,
        string $url,
        string|array|null $image,
        ?string $datePublished,
        ?string $dateModified = null,
        ?array $author = null,
        ?string $inLanguage = null,
        string $type = 'Article',
    ): array {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => $type,
            '@id' => $url.'#article',
            'headline' => $headline,
            'description' => $description,
            'url' => $url,
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $url,
            ],
            'publisher' => ['@id' => self::organizationId()],
        ];

        $images = self::normalizeImages($image);
        if ($images !== null) {
            $data['image'] = $images;
        }
        if (filled($datePublished)) {
            $data['datePublished'] = $datePublished;
        }
        if (filled($dateModified)) {
            $data['dateModified'] = $dateModified;
        }
        if ($author !== null) {
            $data['author'] = $author;
        }
        if (filled($inLanguage)) {
            $data['inLanguage'] = str_replace('_', '-', $inLanguage);
        }

        return $data;
    }

    /**
     * BlogPosting 语义化封装（复用 article() 并对齐 #organization）。
     *
     * @param  array<string, mixed>|null  $author
     * @param  string|list<string>|null  $image
     * @return array<string, mixed>
     */
    public static function blogPosting(
        string $headline,
        string $description,
        string $url,
        string|array|null $image,
        ?string $datePublished,
        ?string $dateModified = null,
        ?array $author = null,
        ?string $inLanguage = null,
    ): array {
        return self::article(
            $headline,
            $description,
            $url,
            $image,
            $datePublished,
            $dateModified,
            $author,
            $inLanguage,
            'BlogPosting',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function webPage(string $name, string $description, string $url): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $name,
            'description' => $description,
            'url' => $url,
        ];
    }

    /**
     * 面包屑结构化数据（BreadcrumbList）。
     *
     * @param  list<array{name: string, url: string}>  $crumbs
     * @return array<string, mixed>
     */
    public static function breadcrumbList(array $crumbs): array
    {
        $items = [];
        foreach ($crumbs as $index => $crumb) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['name'],
                'item' => $crumb['url'],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
    }

    /**
     * 视频结构化数据（VideoObject），uploadDate 建议为 ISO 8601（含时区）。
     *
     * @return array<string, mixed>
     */
    public static function videoObject(
        string $name,
        string $description,
        string $thumbnailUrl,
        string $uploadDate,
        ?string $contentUrl = null,
        ?string $embedUrl = null,
        ?string $duration = null,
    ): array {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'VideoObject',
            'name' => $name,
            'description' => $description,
            'thumbnailUrl' => self::absolute($thumbnailUrl) ?? $thumbnailUrl,
            'uploadDate' => $uploadDate,
        ];

        if (filled($contentUrl)) {
            $data['contentUrl'] = self::absolute($contentUrl) ?? $contentUrl;
        }
        if (filled($embedUrl)) {
            $data['embedUrl'] = self::absolute($embedUrl) ?? $embedUrl;
        }
        if (filled($duration)) {
            $data['duration'] = $duration;
        }

        return $data;
    }

    /**
     * @param  array<array-key, array{q?: mixed, a?: mixed, url?: mixed}>  $faq
     * @return array<string, mixed>
     */
    public static function faqPage(string $name, string $description, string $url, array $faq): array
    {
        $entities = [];
        foreach ($faq as $item) {
            $question = trim((string) ($item['q'] ?? ''));
            $answer = trim((string) ($item['a'] ?? ''));
            if ($question === '' || $answer === '') {
                continue;
            }
            $entity = [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $answer,
                ],
            ];
            $questionUrl = trim((string) ($item['url'] ?? ''));
            if ($questionUrl !== '') {
                $entity['url'] = $questionUrl;
            }
            $entities[] = $entity;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'name' => $name,
            'description' => $description,
            'url' => $url,
            'mainEntity' => $entities,
        ];
    }

    /**
     * @param  string|list<string>|null  $image
     * @return string|list<string>|null
     */
    private static function normalizeImages(string|array|null $image): string|array|null
    {
        if (is_array($image)) {
            $urls = array_values(array_filter(array_map(
                static fn (string $item): ?string => self::absolute($item),
                $image,
            )));

            return $urls === [] ? null : $urls;
        }

        return self::absolute($image);
    }

    private static function absolute(?string $image): ?string
    {
        if (! filled($image)) {
            return null;
        }

        $image = (string) $image;
        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
            return $image;
        }

        return url($image);
    }
}
