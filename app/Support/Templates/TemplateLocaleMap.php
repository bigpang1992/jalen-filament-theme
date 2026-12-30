<?php

declare(strict_types=1);

namespace App\Support\Templates;

use App\Support\FrontTemplates;

final class TemplateLocaleMap
{
    /** @var list<string> */
    public const LOCALES = ['zh_CN', 'zh_TW', 'en', 'es', 'fr', 'de', 'ja'];

    /** @return array<string, array<string, mixed>> */
    public static function localized(string $slug): array
    {
        $previous = app()->getLocale();
        $out = [];

        foreach (self::LOCALES as $locale) {
            app()->setLocale($locale);
            $row = FrontTemplates::find($slug);
            if (is_array($row)) {
                $out[$locale] = $row;
            }
        }

        app()->setLocale($previous);

        return $out;
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLocale
     * @param  callable(array<string, mixed>): array<string, mixed>  $extract
     * @return array<string, array<string, mixed>>
     */
    public static function map(array $byLocale, callable $extract): array
    {
        $map = [];
        foreach (self::LOCALES as $locale) {
            if (! isset($byLocale[$locale])) {
                continue;
            }
            $map[$locale] = $extract($byLocale[$locale]);
        }

        return $map;
    }
}
