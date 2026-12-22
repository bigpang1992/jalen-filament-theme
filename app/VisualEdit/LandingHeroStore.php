<?php

namespace App\VisualEdit;

use App\Models\Landing\LandingPage;
use App\Support\FrontLocale;
use Jalen\FilamentTheme\VisualEdit\Contracts\VisualEditStore;

/** 落地页主视觉文案，写回 blocks 与当前语言的 i18n.blocks。 */
final class LandingHeroStore implements VisualEditStore
{
    /** @var list<string> */
    private const FIELDS = ['kicker', 'headline', 'lead', 'cta_primary', 'cta_secondary'];

    public function __construct(private readonly string $slug) {}

    public function applyPatches(array $patches): int
    {
        $page = LandingPage::query()->where('slug', $this->slug)->first();
        if (! $page) {
            return 0;
        }

        $locale = FrontLocale::normalize(app()->getLocale());
        $i18n = is_array($page->i18n) ? $page->i18n : [];
        $bucket = is_array($i18n[$locale] ?? null) ? $i18n[$locale] : [];
        $blocks = is_array($bucket['blocks'] ?? null) ? $bucket['blocks'] : [];
        if ($blocks === []) {
            $blocks = is_array($page->blocks) ? $page->blocks : [];
        }
        $hero = is_array($blocks['hero'] ?? null) ? $blocks['hero'] : [];
        $base = is_array($page->blocks) ? $page->blocks : [];
        $baseHero = is_array($base['hero'] ?? null) ? $base['hero'] : [];
        $updated = 0;

        foreach ($patches as $path => $value) {
            if (! is_string($path) || ! str_starts_with($path, 'hero.') || ! is_string($value)) {
                continue;
            }
            $field = substr($path, 5);
            if (! in_array($field, self::FIELDS, true)) {
                continue;
            }
            $text = mb_substr(trim($value), 0, 300);
            $hero[$field] = $text;
            if (in_array($locale, ['zh_CN', 'zh_TW'], true)) {
                $baseHero[$field] = $text;
            }
            $updated++;
        }

        if ($updated === 0) {
            return 0;
        }

        $blocks['hero'] = $hero;
        $bucket['blocks'] = $blocks;
        $i18n[$locale] = $bucket;
        $page->i18n = $i18n;
        if (in_array($locale, ['zh_CN', 'zh_TW'], true)) {
            $base['hero'] = $baseHero;
            $page->blocks = $base;
        }
        $page->save();

        return $updated;
    }
}
