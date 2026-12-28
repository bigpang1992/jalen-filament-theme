<?php

declare(strict_types=1);

namespace App\Support\FrontPage;

use App\Models\Landing\LandingPage;
use App\Support\FrontJsonLd;
use App\Support\FrontSkin;
use App\Support\LandingMedia;
use App\Support\SiteKind;
use Closure;

final class ContentPages
{
    private const LANDING_BLOCKS = ['hero', 'features', 'stats', 'process', 'cases', 'faq', 'gallery', 'form', 'cta'];

    /** @return array<string, Closure(array<string, mixed>): array<string, mixed>> */
    public static function map(): array
    {
        return [
            'front.skins.applied' => static fn (array $data): array => self::applied($data),
            'front.templates.index' => static fn (array $data): array => self::templatesIndex($data),
            'front.templates.show' => static fn (array $data): array => self::templatesShow($data),
            'front.templates.previews.shell' => static fn (array $data): array => ContentPreviews::shell($data),
            'front.templates.previews.official-corp' => static fn (array $data): array => ContentPreviews::corp($data),
            'front.landing.show' => static fn (array $data): array => self::landing($data),
            ...ContentCmsPages::map(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function applied(array $data): array
    {
        $template = $data['template'];

        return [
            'title' => $template['title'] ?? __('front.home.title'),
            'description' => $template['summary'] ?? __('front.meta.home_description'),
            'live' => FrontSkin::liveTemplate($template, ['brand' => $data['siteName']]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function templatesIndex(array $data): array
    {
        $kind = SiteKind::current();
        $count = ['count' => count($data['templates'])];

        $description = __('front.meta.templates_description_'.$kind);
        if ($description === 'front.meta.templates_description_'.$kind) {
            $description = __('front.meta.templates_description');
        }

        $heroTitle = __('front.templates.hero_title_'.$kind);
        $heroLead = __('front.templates.hero_lead_'.$kind, $count);
        if ($heroTitle === 'front.templates.hero_title_'.$kind) {
            $heroTitle = __('front.templates.hero_title');
            $heroLead = __('front.templates.hero_lead', $count);
        }

        return [
            'kind' => $kind,
            'title' => __('front.templates.title'),
            'description' => $description,
            'heroTitle' => $heroTitle,
            'heroLead' => $heroLead,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function templatesShow(array $data): array
    {
        $template = $data['template'];
        $replace = [
            'count' => count($data['templates']),
            'list' => '<a href="'.e(route('front.templates.index')).'">'.e(__('front.templates.list')).'</a>',
        ];
        $footKey = 'front.templates.foot_'.SiteKind::current();
        $foot = __($footKey, $replace);
        if ($foot === $footKey) {
            $foot = __('front.templates.foot', $replace);
        }

        return [
            'title' => $template['title'],
            'description' => $template['summary'],
            'promptId' => 'jf-prompt-'.$template['slug'],
            'foot' => $foot,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function landing(array $data): array
    {
        /** @var LandingPage $page */
        $page = $data['page'];
        $blocks = [];
        foreach (self::LANDING_BLOCKS as $key) {
            $block = $page->block($key);
            $blocks[$key] = is_array($block) ? $block : [];
        }

        $hero = $blocks['hero'];
        $description = $page->t('seo_description') ?: ($hero['lead'] ?? __('front.meta.default_description'));
        $heroImage = LandingMedia::url($hero['image'] ?? null);
        $video = $hero['video'] ?? null;
        $pageName = (string) ($hero['headline'] ?? $page->t('title'));
        $pageLead = (string) $description;

        $out = $blocks + [
            'title' => $page->t('seo_title') ?: $page->t('title'),
            'description' => $description,
            'formEnabled' => (bool) ($blocks['form']['enabled'] ?? true),
            'heroImage' => $heroImage,
            'heroVideo' => LandingMedia::exists($video) ? LandingMedia::url($video) : null,
            'skinClass' => 'jf-land--'.preg_replace('/[^a-z0-9\-]/', '', (string) ($page->skin ?: 'landing-trial')),
            'pageName' => $pageName,
            'pageLead' => $pageLead,
            'jsonLd' => $blocks['faq'] !== []
                ? FrontJsonLd::faqPage($pageName, $pageLead, url()->current(), $blocks['faq'])
                : FrontJsonLd::webPage($pageName, $pageLead, url()->current()),
        ];
        if ($heroImage) {
            $out['ogImage'] = $heroImage;
        }

        return $out;
    }
}
