<?php

declare(strict_types=1);

namespace App\Support\FrontPage;

use App\Support\SiteKind;

final class ContentPreviews
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function shell(array $data): array
    {
        $template = $data['template'];
        $p = $template['preview'] ?? [];
        $layout = $template['layout'] ?? 'hero';
        $siteName = $data['siteName'] ?? config('app.name', 'Jalen');
        $live = (bool) ($data['live'] ?? ($template['live'] ?? false));
        $brand = (string) ($p['brand'] ?? $template['industry'] ?? __('front.templates.preview_brand'));
        $kind = SiteKind::current();
        $isOfficial = ($template['layout'] ?? '') === 'official' || $kind === SiteKind::OFFICIAL;

        return [
            'p' => $p,
            'layout' => $layout,
            'tone' => $template['tone'] ?? 'teal',
            'blocks' => self::list($p, 'blocks'),
            'nav' => is_array($p['nav'] ?? null)
                ? $p['nav']
                : [__('front.templates.preview_home'), __('front.templates.preview_highlights'), __('front.templates.preview_contact')],
            'stats' => self::list($p, 'stats'),
            'brand' => $live ? (string) ($siteName ?: $brand) : $brand,
            'siteName' => $siteName,
            'sectionTitle' => (string) ($p['section_title'] ?? __('front.templates.preview_why')),
            'sectionLead' => (string) ($p['section_lead'] ?? ''),
            'ctaBand' => (string) ($p['cta_band'] ?? __('front.templates.preview_cta')),
            'quote' => $p['quote'] ?? null,
            'visual' => (string) ($p['visual'] ?? $layout),
            'live' => $live,
            'kind' => $kind,
            'isOfficial' => $isOfficial,
            'news' => self::list($p, 'news'),
            'cases' => self::list($p, 'cases'),
            'products' => self::list($p, 'products'),
            'ctaHref' => $isOfficial && $live ? route('front.cms.contact') : '#jf-landing-form',
            'secondaryHref' => route('front.about'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function corp(array $data): array
    {
        $template = $data['template'];
        $p = $template['preview'] ?? [];
        $nav = self::list($p, 'nav');
        $categories = self::list($p, 'product_categories');
        $brand = (string) ($p['brand'] ?? $template['industry'] ?? __('front.templates.preview_brand'));
        $live = (bool) ($data['live'] ?? ($template['live'] ?? false));
        $half = (int) ceil(max(count($nav), 1) / 2);

        return [
            'p' => $p,
            'nav' => $nav,
            'stats' => self::list($p, 'stats'),
            'news' => self::list($p, 'news'),
            'products' => $categories !== [] ? $categories : self::list($p, 'products'),
            'brand' => $live ? (string) (($data['siteName'] ?? '') ?: $brand) : $brand,
            'live' => $live,
            'explore' => (string) ($p['explore'] ?? __('front.templates.preview_explore')),
            'half' => $half,
            'navLeft' => array_slice($nav, 0, $half),
            'navRight' => array_slice($nav, $half),
        ];
    }

    /** @return array<mixed> */
    private static function list(mixed $preview, string $key): array
    {
        return is_array($preview[$key] ?? null) ? $preview[$key] : [];
    }
}
