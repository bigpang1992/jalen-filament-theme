<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Filament\Support\I18n\I18nPayloadCodec;
use App\Filament\Support\I18n\I18nSpecs;
use App\Filament\Support\I18n\LandingI18nAdapter;
use App\Support\FrontLocale;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

/**
 * 后台多语言表单门面：委托至 I18nSpecs / I18nPayloadCodec / LandingI18nAdapter。
 */
final class FrontI18nForm
{
    public const DEFAULT_LOCALE = 'zh_CN';

    /** @var list<string> */
    public const EXTRA_LOCALES = ['zh_TW', 'en', 'es', 'fr', 'de', 'ja', 'ar'];

    public const SPEC_LANDING = 'landing';

    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function forumSpec(bool $withDescription = false): array
    {
        return I18nSpecs::forum($withDescription);
    }

    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function channelSpec(): array
    {
        return I18nSpecs::channel();
    }

    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function pageSpec(): array
    {
        return I18nSpecs::page();
    }

    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function articleSpec(): array
    {
        return I18nSpecs::article();
    }

    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function productSpec(): array
    {
        return I18nSpecs::product();
    }

    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function categorySpec(): array
    {
        return I18nSpecs::category();
    }

    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function caseSpec(): array
    {
        return I18nSpecs::case();
    }

    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function linkSpec(): array
    {
        return I18nSpecs::link();
    }

    /** @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}> */
    public static function profileSpec(): array
    {
        return I18nSpecs::profile();
    }

    /** @return list<string> 当前启用、且不是默认语言的译文 Tab。 */
    public static function tabLocales(): array
    {
        $default = FrontLocale::defaultCode();
        $locales = [];
        foreach (FrontLocale::publicCodes() as $code) {
            if ($code === '' || $code === $default || ! FrontLocale::isSupported($code)) {
                continue;
            }
            if (! in_array($code, $locales, true)) {
                $locales[] = $code;
            }
        }

        return $locales;
    }

    /** @param  list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>|string  $spec */
    public static function section(array|string $spec): Section
    {
        $tabs = [];
        foreach (self::tabLocales() as $locale) {
            $tabs[] = Tab::make(FrontLocale::label($locale))
                ->schema($spec === self::SPEC_LANDING
                    ? LandingI18nAdapter::schema($locale)
                    : self::localeSchema($locale, is_array($spec) ? $spec : []));
        }

        $schema = [];
        if ($tabs !== []) {
            $schema[] = Tabs::make('front_i18n_tabs')
                ->tabs($tabs)
                ->columnSpanFull();
        }

        return Section::make(__('admin.sections.i18n'))
            ->description($tabs === [] ? __('admin.fields.i18n_kept') : __('admin.fields.i18n_help'))
            ->schema($schema)
            ->collapsed($tabs === [])
            ->columnSpanFull();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>|string  $spec
     * @return array<string, mixed>
     */
    public static function unpackFill(array $data, array|string $spec): array
    {
        $i18n = I18nPayloadCodec::normalizeI18n($data['i18n'] ?? null);
        $copy = [];

        foreach (self::tabLocales() as $locale) {
            $row = is_array($i18n[$locale] ?? null) ? $i18n[$locale] : [];
            $copy[$locale] = $spec === self::SPEC_LANDING
                ? LandingI18nAdapter::unpack($row)
                : I18nPayloadCodec::unpackSimple($row, is_array($spec) ? $spec : []);
        }

        $data['locale_copy'] = $copy;
        unset($data['i18n']);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>|string  $spec
     * @return array<string, mixed>
     */
    public static function packSave(array $data, array|string $spec, mixed $existing = null): array
    {
        $existingI18n = I18nPayloadCodec::normalizeI18n($existing ?? ($data['i18n'] ?? null));
        $copy = is_array($data['locale_copy'] ?? null) ? $data['locale_copy'] : [];
        $visible = self::tabLocales();
        $default = FrontLocale::defaultCode();
        $i18n = [];

        foreach ($existingI18n as $locale => $row) {
            if (! is_array($row) || $locale === $default) {
                continue;
            }
            $i18n[$locale] = $row;
        }

        $zh = is_array($existingI18n[$default] ?? null) ? $existingI18n[$default] : [];
        if ($spec === self::SPEC_LANDING) {
            $zh['title'] = $data['title'] ?? ($zh['title'] ?? null);
            $zh['seo_title'] = $data['seo_title'] ?? ($zh['seo_title'] ?? null);
            $zh['seo_description'] = $data['seo_description'] ?? ($zh['seo_description'] ?? null);
            $zh['blocks'] = is_array($data['blocks'] ?? null) ? $data['blocks'] : ($zh['blocks'] ?? []);
        } else {
            foreach (is_array($spec) ? $spec : [] as $field) {
                $name = $field['name'];
                if ($name === 'stats_text') {
                    $zh['stats'] = I18nPayloadCodec::textToStats((string) ($data['stats_text'] ?? ''));
                    continue;
                }
                if ($name === 'stats' || $field['type'] === 'stats') {
                    $zh['stats'] = I18nPayloadCodec::normalizeStats($data[$name] ?? null);
                    continue;
                }
                if (array_key_exists($name, $data)) {
                    $zh[$name] = $data[$name];
                }
            }
        }
        if (! in_array($default, $visible, true)) {
            $i18n[$default] = I18nPayloadCodec::cleanLocaleRow($zh);
        }

        foreach ($visible as $locale) {
            if ($locale === $default || ! array_key_exists($locale, $copy)) {
                continue;
            }
            $prev = is_array($existingI18n[$locale] ?? null) ? $existingI18n[$locale] : [];
            $input = is_array($copy[$locale] ?? null) ? $copy[$locale] : [];
            $row = $spec === self::SPEC_LANDING
                ? LandingI18nAdapter::pack($input, $prev)
                : I18nPayloadCodec::packSimple($input, $prev, is_array($spec) ? $spec : []);
            if ($row !== []) {
                $i18n[$locale] = $row;
            } else {
                unset($i18n[$locale]);
            }
        }

        $data['i18n'] = $i18n === [] ? null : $i18n;
        unset($data['locale_copy']);

        return $data;
    }

    /** @return array<string, mixed> */
    public static function normalizeI18n(mixed $value): array
    {
        return I18nPayloadCodec::normalizeI18n($value);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function landingBlocksFromRow(array $row): array
    {
        return LandingI18nAdapter::blocksFromRow($row);
    }

    public static function blank(mixed $value): bool
    {
        return I18nPayloadCodec::blank($value);
    }

    /** @return list<array{value: string, label: string}> */
    public static function normalizeStats(mixed $stats): array
    {
        return I18nPayloadCodec::normalizeStats($stats);
    }

    public static function statsToText(mixed $stats): string
    {
        return I18nPayloadCodec::statsToText($stats);
    }

    /** @return list<array{value: string, label: string}> */
    public static function textToStats(string $text): array
    {
        return I18nPayloadCodec::textToStats($text);
    }

    /**
     * @param  list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>  $spec
     * @return list<TextInput|Textarea|RichEditor|Repeater>
     */
    private static function localeSchema(string $locale, array $spec): array
    {
        $fields = [];
        foreach ($spec as $field) {
            $path = 'locale_copy.'.$locale.'.'.$field['name'];
            $component = match ($field['type']) {
                'textarea' => Textarea::make($path)->rows($field['rows'] ?? 3)->columnSpanFull(),
                'rich' => RichEditor::make($path)->columnSpanFull(),
                'stats' => Repeater::make($path)
                    ->schema([
                        TextInput::make('value')->label(__('admin.landing.stat_value'))->maxLength(40),
                        TextInput::make('label')->label(__('admin.landing.stat_label'))->maxLength(80),
                    ])
                    ->columns(2)
                    ->defaultItems(0)
                    ->columnSpanFull(),
                default => TextInput::make($path)->maxLength($field['max'] ?? 255),
            };
            $component->label($field['label']);
            if (isset($field['helper'])) {
                $component->helperText($field['helper']);
            }
            $fields[] = $component;
        }

        return $fields;
    }
}
