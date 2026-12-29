<?php

namespace App\Support;

use App\Support\Templates\ForumTemplates;
use App\Support\Templates\LandingTemplates;
use App\Support\Templates\OfficialTemplates;
use App\Support\Templates\ShopTemplates;
use App\Support\Templates\StarterTemplates;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;

final class FrontTemplates
{
    /**
     * 当前站点类型可见的模板。
     *
     * @return list<array<string, mixed>>
     */
    public static function all(?string $kind = null): array
    {
        $kind ??= SiteKind::current();
        $rows = [];

        foreach (self::definitions() as $row) {
            $kinds = is_array($row['kinds'] ?? null) ? $row['kinds'] : [SiteKind::STARTER];
            if (! in_array($kind, $kinds, true)) {
                continue;
            }
            $rows[] = self::localize(self::normalize($row));
        }

        return $rows;
    }

    /**
     * 全部站点类型的模板（脚本 / 提示词生成用）。
     *
     * @return list<array<string, mixed>>
     */
    public static function every(): array
    {
        return array_values(array_map(
            static fn (array $row): array => self::localize(self::normalize($row)),
            self::definitions(),
        ));
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public static function groupedByIndustry(): array
    {
        $groups = [];

        foreach (self::all() as $template) {
            $industry = (string) $template['industry'];
            $groups[$industry][] = $template;
        }

        return $groups;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $slug, ?string $kind = null): ?array
    {
        foreach (self::all($kind) as $template) {
            if ($template['slug'] === $slug) {
                return $template;
            }
        }

        return null;
    }

    public static function findAny(string $slug): ?array
    {
        foreach (self::every() as $template) {
            if ($template['slug'] === $slug) {
                return $template;
            }
        }

        return null;
    }

    public static function belongsToCurrentKind(string $slug): bool
    {
        return self::find($slug) !== null;
    }

    public static function prompt(string $slug): string
    {
        $path = resource_path('ai-prompts/'.$slug.'.md');
        $raw = File::isFile($path) ? trim((string) File::get($path)) : '';
        $locale = FrontLocale::normalize(app()->getLocale());

        if ($locale === 'zh_CN') {
            return $raw;
        }
        if ($locale === 'zh_TW') {
            return $raw === '' ? '' : (string) ZhTw::convert($raw);
        }

        $template = self::findAny($slug) ?? [];

        return trim((string) __('front.templates.prompt_body', [
            'slug' => $slug,
            'title' => (string) ($template['title'] ?? $slug),
            'industry' => (string) ($template['industry'] ?? ''),
            'style' => (string) ($template['style'] ?? ''),
            'summary' => (string) ($template['summary'] ?? ''),
        ]));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function definitions(): array
    {
        return array_merge(
            StarterTemplates::definitions(),
            OfficialTemplates::definitions(),
            LandingTemplates::definitions(),
            ShopTemplates::definitions(),
            ForumTemplates::definitions(),
        );
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function normalize(array $row): array
    {
        $row['kinds'] = is_array($row['kinds'] ?? null) && $row['kinds'] !== []
            ? array_values($row['kinds'])
            : [SiteKind::STARTER];
        $row['category'] = $row['industry'];
        $row['accent'] = $row['tone'] ?? 'teal';
        $row['preview_view'] = is_string($row['preview_view'] ?? null) && $row['preview_view'] !== ''
            ? $row['preview_view']
            : 'front.templates.previews.shell';

        $preview = is_array($row['preview'] ?? null) ? $row['preview'] : [];
        $preview['brand'] = $preview['brand'] ?? ((string) ($row['industry'] ?? '品牌').'示例');
        $preview['nav'] = $preview['nav'] ?? ['首页', '亮点', '联系'];
        $preview['visual'] = $preview['visual'] ?? ($row['layout'] ?? 'hero');
        $preview['section_title'] = $preview['section_title'] ?? '为什么选择我们';
        $preview['cta_band'] = $preview['cta_band'] ?? '准备好了？从这一步开始。';
        $row['preview'] = $preview;

        return $row;
    }

    /**
     * 非 zh_CN 时用 lang/{locale}/front_templates.php 覆盖文案；缺键时回退英文。
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function localize(array $row): array
    {
        $slug = (string) ($row['slug'] ?? '');
        if ($slug === '') {
            return $row;
        }

        $locale = FrontLocale::normalize(app()->getLocale());
        if ($locale === 'zh_CN' || $locale === '') {
            unset($row['locales']);

            return $row;
        }
        if ($locale === 'zh_TW') {
            $converted = self::convertTree($row);
            unset($converted['locales']);

            return $converted;
        }

        $t = null;
        $locales = is_array($row['locales'] ?? null) ? $row['locales'] : [];
        $key = 'front_templates.'.$slug;
        if (Lang::has($key)) {
            $translated = trans($key);
            $t = is_array($translated) ? $translated : null;
        } elseif (isset($locales[$locale]) && is_array($locales[$locale])) {
            $t = $locales[$locale];
        }

        unset($row['locales']);

        if (! is_array($t) && $locale !== 'en') {
            if (Lang::has($key, 'en')) {
                $translated = trans($key, [], 'en');
                $t = is_array($translated) ? $translated : null;
            } elseif (isset($locales['en']) && is_array($locales['en'])) {
                $t = $locales['en'];
            }
        }

        if (! is_array($t) && $locale === 'en' && isset($locales['en']) && is_array($locales['en'])) {
            $t = $locales['en'];
        }

        if (! is_array($t)) {
            return $row;
        }

        foreach (['industry', 'style', 'title', 'summary'] as $field) {
            if (isset($t[$field]) && is_string($t[$field]) && $t[$field] !== '') {
                $row[$field] = $t[$field];
            }
        }

        if (isset($t['tags']) && is_array($t['tags'])) {
            $row['tags'] = array_values($t['tags']);
        }

        if (isset($t['preview']) && is_array($t['preview'])) {
            $row['preview'] = self::mergePreview(
                is_array($row['preview'] ?? null) ? $row['preview'] : [],
                $t['preview'],
            );
        }

        if (isset($t['content']) && is_array($t['content'])) {
            $row['content'] = self::mergeTree(
                is_array($row['content'] ?? null) ? $row['content'] : [],
                $t['content'],
            );
        }

        $row['category'] = $row['industry'];

        return $row;
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $overlay
     * @return array<string, mixed>
     */
    private static function mergePreview(array $base, array $overlay): array
    {
        foreach ($overlay as $key => $value) {
            if ($key === 'blocks' && is_array($value)) {
                $blocks = is_array($base['blocks'] ?? null) ? $base['blocks'] : [];
                foreach ($value as $i => $block) {
                    if (! is_array($block)) {
                        continue;
                    }
                    $blocks[$i] = array_merge(
                        is_array($blocks[$i] ?? null) ? $blocks[$i] : [],
                        $block,
                    );
                }
                $base['blocks'] = $blocks;

                continue;
            }

            if ($key === 'stats' && is_array($value)) {
                $stats = is_array($base['stats'] ?? null) ? $base['stats'] : [];
                foreach ($value as $i => $stat) {
                    if (! is_array($stat)) {
                        continue;
                    }
                    $stats[$i] = array_merge(
                        is_array($stats[$i] ?? null) ? $stats[$i] : [],
                        $stat,
                    );
                }
                $base['stats'] = $stats;

                continue;
            }

            if ($key === 'quote' && is_array($value)) {
                $base['quote'] = array_merge(
                    is_array($base['quote'] ?? null) ? $base['quote'] : [],
                    $value,
                );

                continue;
            }

            if (in_array($key, ['news', 'cases', 'products', 'product_categories'], true) && is_array($value)) {
                $items = is_array($base[$key] ?? null) ? $base[$key] : [];
                foreach ($value as $i => $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $items[$i] = array_merge(
                        is_array($items[$i] ?? null) ? $items[$i] : [],
                        $item,
                    );
                }
                $base[$key] = $items;

                continue;
            }

            $base[$key] = $value;
        }

        return $base;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function convertTree(array $row): array
    {
        /** @var array<string, mixed> $converted */
        $converted = ZhTw::convert($row);
        $converted['slug'] = $row['slug'] ?? ($converted['slug'] ?? '');
        if (isset($row['layout'])) {
            $converted['layout'] = $row['layout'];
        }
        if (isset($row['tone'])) {
            $converted['tone'] = $row['tone'];
        }
        if (isset($row['preview']['visual'])) {
            $converted['preview']['visual'] = $row['preview']['visual'];
        }
        if (isset($row['kinds'])) {
            $converted['kinds'] = $row['kinds'];
        }
        if (isset($row['slug'])) {
            $converted['slug'] = $row['slug'];
        }

        return $converted;
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $overlay
     * @return array<string, mixed>
     */
    private static function mergeTree(array $base, array $overlay): array
    {
        foreach ($overlay as $key => $value) {
            if (is_array($value) && isset($base[$key]) && is_array($base[$key]) && self::isAssoc($value)) {
                $base[$key] = self::mergeTree($base[$key], $value);

                continue;
            }
            $base[$key] = $value;
        }

        return $base;
    }

    /**
     * @param  array<mixed>  $value
     */
    private static function isAssoc(array $value): bool
    {
        if ($value === []) {
            return false;
        }

        return array_keys($value) !== range(0, count($value) - 1);
    }
}
