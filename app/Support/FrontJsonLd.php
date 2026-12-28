<?php

namespace App\Support;

/**
 * 内容页结构化数据。子页把返回值赋给布局的 $jsonLd 即可覆盖默认站点图。
 */
final class FrontJsonLd
{
    /**
     * @return array<string, mixed>
     */
    public static function product(
        string $name,
        string $description,
        string $url,
        ?string $image,
        float $price,
        string $currency,
        ?string $sku,
        bool $inStock,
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

        $imageUrl = self::absolute($image);
        if ($imageUrl !== null) {
            $data['image'] = $imageUrl;
        }
        if (filled($sku)) {
            $data['sku'] = $sku;
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public static function article(
        string $headline,
        string $description,
        string $url,
        ?string $image,
        ?string $datePublished,
    ): array {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $headline,
            'description' => $description,
            'url' => $url,
            'mainEntityOfPage' => $url,
        ];

        $imageUrl = self::absolute($image);
        if ($imageUrl !== null) {
            $data['image'] = $imageUrl;
        }
        if (filled($datePublished)) {
            $data['datePublished'] = $datePublished;
        }

        return $data;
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
     * @param  array<array-key, array{q?: mixed, a?: mixed}>  $faq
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
            $entities[] = [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $answer,
                ],
            ];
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
