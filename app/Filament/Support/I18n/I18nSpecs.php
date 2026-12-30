<?php

declare(strict_types=1);

namespace App\Filament\Support\I18n;

/**
 * 后台多语言表单字段定义（单一真源）。
 */
final class I18nSpecs
{
    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function forum(bool $withDescription = false): array
    {
        $spec = [self::text('name', (string) __('admin.fields.name'), 80)];
        if ($withDescription) {
            $spec[] = self::text('description', (string) __('admin.fields.description'), 255);
        }

        return $spec;
    }

    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function channel(): array
    {
        return [self::text('title', (string) __('admin.fields.title'), 120)];
    }

    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function page(): array
    {
        return [
            self::text('title', (string) __('admin.fields.title'), 180),
            self::textarea('excerpt', (string) __('admin.fields.description'), 2),
            self::rich('body', (string) __('admin.fields.content')),
            self::text('seo_title', (string) __('admin.fields.seo_title'), 80),
            self::text('seo_description', (string) __('admin.fields.seo_description'), 180),
        ];
    }

    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function article(): array
    {
        return [
            self::text('title', (string) __('admin.fields.title'), 180),
            self::text('category', (string) __('admin.fields.category'), 80),
            self::textarea('excerpt', (string) __('admin.fields.description'), 2),
            self::rich('body', (string) __('admin.fields.content')),
            self::text('seo_title', (string) __('admin.fields.seo_title'), 80),
            self::text('seo_description', (string) __('admin.fields.seo_description'), 180),
        ];
    }

    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function product(): array
    {
        return [
            self::text('title', (string) __('admin.fields.title'), 180),
            self::textarea('excerpt', (string) __('admin.fields.description'), 2),
            self::textarea('specs', (string) __('admin.cms.specs'), 4, (string) __('admin.cms.specs_help')),
            self::rich('body', (string) __('admin.fields.content')),
            self::text('seo_title', (string) __('admin.fields.seo_title'), 80),
            self::text('seo_description', (string) __('admin.fields.seo_description'), 180),
        ];
    }

    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function category(): array
    {
        return [
            self::text('title', (string) __('admin.fields.title'), 120),
            self::textarea('excerpt', (string) __('admin.fields.description'), 2),
        ];
    }

    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function case(): array
    {
        return [
            self::text('title', (string) __('admin.fields.title'), 180),
            self::text('client', (string) __('admin.cms.client'), 120),
            self::textarea('excerpt', (string) __('admin.fields.description'), 2),
            self::rich('body', (string) __('admin.fields.content')),
            self::text('seo_title', (string) __('admin.fields.seo_title'), 80),
            self::text('seo_description', (string) __('admin.fields.seo_description'), 180),
        ];
    }

    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function link(): array
    {
        return [self::text('title', (string) __('admin.fields.title'), 120)];
    }

    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function profile(): array
    {
        return [
            self::text('address', (string) __('admin.cms.address'), 255),
            self::text('hours', (string) __('admin.cms.hours'), 120),
            self::text('wechat', (string) __('admin.cms.wechat'), 80),
            self::textarea('about_lead', (string) __('admin.cms.about_lead'), 6),
            self::stats('stats', (string) __('admin.cms.stats')),
        ];
    }

    /** @return array{name: string, type: string, label: string, max: int} */
    private static function text(string $name, string $label, int $max): array
    {
        return ['name' => $name, 'type' => 'text', 'label' => $label, 'max' => $max];
    }

    /** @return array{name: string, type: string, label: string, rows: int, helper?: string} */
    private static function textarea(string $name, string $label, int $rows, ?string $helper = null): array
    {
        $field = ['name' => $name, 'type' => 'textarea', 'label' => $label, 'rows' => $rows];
        if ($helper !== null) {
            $field['helper'] = $helper;
        }

        return $field;
    }

    /** @return array{name: string, type: string, label: string} */
    private static function rich(string $name, string $label): array
    {
        return ['name' => $name, 'type' => 'rich', 'label' => $label];
    }

    /** @return array{name: string, type: string, label: string} */
    private static function stats(string $name, string $label): array
    {
        return ['name' => $name, 'type' => 'stats', 'label' => $label];
    }
}
