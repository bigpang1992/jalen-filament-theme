<?php

namespace App\Support\Templates;

use App\Support\FrontSkin;
use App\Support\SiteKind;

/** 论坛商城皮肤。文案取自各语言 front.php 的 forum 段。 */
final class ForumTemplates
{
    private const LOCALES = ['en', 'es', 'fr', 'de', 'ja', 'ar'];

    /** @return list<array<string, mixed>> */
    public static function definitions(): array
    {
        $locales = [];
        foreach (self::LOCALES as $locale) {
            $locales[$locale] = self::copy($locale);
        }

        $base = self::copy('zh_CN');
        $base['preview']['visual'] = 'cards';

        return [[
            'slug' => FrontSkin::FORUM,
            'kinds' => [SiteKind::FORUM_SHOP],
            'layout' => 'docs',
            'tone' => 'light',
            ...$base,
            'locales' => $locales,
        ]];
    }

    /** @return array<string, mixed> */
    private static function copy(string $locale): array
    {
        $t = static fn (string $key): string => (string) __('front.forum.'.$key, [], $locale);
        $headline = $t('portal_headline');

        return [
            'industry' => $t('skin_industry'),
            'style' => $t('skin_style'),
            'title' => $t('skin_title'),
            'summary' => $t('skin_summary'),
            'tags' => [$t('nav_forum'), $t('nav_shop'), $t('nav_membership')],
            'preview' => [
                'brand' => $t('brand'),
                'nav' => [$t('nav_portal'), $t('nav_forum'), $t('nav_shop'), $t('nav_membership')],
                'kicker' => $t('skin_industry'),
                'headline' => $headline,
                'lead' => $t('portal_lead'),
                'cta' => $t('enter_forum'),
                'cta_primary' => $t('enter_forum'),
                'cta_secondary' => $t('enter_shop'),
                'cta_band' => $headline,
                'section_title' => $t('boards'),
                'section_lead' => $t('skin_summary'),
                'blocks' => [
                    ['title' => $t('nav_forum'), 'text' => $t('skin_block_forum')],
                    ['title' => $t('nav_shop'), 'text' => $t('skin_block_shop')],
                    ['title' => $t('nav_membership'), 'text' => $t('skin_block_member')],
                ],
            ],
        ];
    }
}
