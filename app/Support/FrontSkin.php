<?php

namespace App\Support;

/**
 * 把模板中心的预览样例提升为可应用到真实站点的皮肤。
 */
final class FrontSkin
{
    public const CORP = 'official-corp';

    public const MALL = 'shop-mall';

    public const FORUM = 'forum-community';

    public static function currentSlug(): ?string
    {
        $slug = SiteRuntime::skin();
        if ($slug === null && SiteKind::is(SiteKind::OFFICIAL)) {
            $slug = self::CORP;
        }
        if ($slug === null && SiteKind::is(SiteKind::SHOP)) {
            $slug = self::MALL;
        }
        if ($slug === null && SiteKind::is(SiteKind::FORUM_SHOP)) {
            $slug = self::FORUM;
        }
        if ($slug === null) {
            return null;
        }

        return FrontTemplates::belongsToCurrentKind($slug) ? $slug : null;
    }

    public static function usesCorpUi(): bool
    {
        return self::currentSlug() === self::CORP;
    }

    public static function usesMallUi(): bool
    {
        return SiteKind::is(SiteKind::SHOP);
    }

    public static function usesForumUi(): bool
    {
        return SiteKind::is(SiteKind::FORUM_SHOP);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function current(): ?array
    {
        $slug = self::currentSlug();

        return $slug ? FrontTemplates::find($slug) : null;
    }

    public static function apply(string $slug): void
    {
        SiteRuntime::setSkin($slug);
    }

    /** 仅演示底座套用模板时覆盖演示文案；成品站换皮肤只改 slug。 */
    public static function applyWithDemoContent(string $slug): void
    {
        self::apply($slug);
        TemplateApplier::apply($slug);
    }

    public static function clear(): void
    {
        SiteRuntime::setSkin(null);
    }

    /**
     * 用站点品牌覆盖预览文案，供真实首页 / 落地页渲染。
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function liveTemplate(?array $template = null, array $overrides = []): array
    {
        $template ??= self::current() ?? [];
        $preview = is_array($template['preview'] ?? null) ? $template['preview'] : [];

        foreach ($overrides as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $preview[$key] = $value;
        }

        $template['preview'] = $preview;
        $template['live'] = true;

        return $template;
    }
}
