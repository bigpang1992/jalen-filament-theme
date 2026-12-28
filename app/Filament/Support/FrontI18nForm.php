<?php

namespace App\Filament\Support;

use App\Support\FrontLocale;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

final class FrontI18nForm
{
    public const DEFAULT_LOCALE = 'zh_CN';

    /** @var list<string> */
    public const EXTRA_LOCALES = ['zh_TW', 'en', 'es', 'fr', 'de', 'ja', 'ar'];

    public const SPEC_LANDING = 'landing';

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>
     */
    public static function forumSpec(bool $withDescription = false): array
    {
        $spec = [self::text('name', (string) __('admin.fields.name'), 80)];
        if ($withDescription) {
            $spec[] = self::text('description', (string) __('admin.fields.description'), 255);
        }

        return $spec;
    }

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>
     */
    public static function channelSpec(): array
    {
        return [
            self::text('title', (string) __('admin.fields.title'), 120),
        ];
    }

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>
     */
    public static function pageSpec(): array
    {
        return [
            self::text('title', (string) __('admin.fields.title'), 180),
            self::textarea('excerpt', (string) __('admin.fields.description'), 2),
            self::rich('body', (string) __('admin.fields.content')),
            self::text('seo_title', (string) __('admin.fields.seo_title'), 80),
            self::text('seo_description', (string) __('admin.fields.seo_description'), 180),
        ];
    }

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>
     */
    public static function articleSpec(): array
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

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>
     */
    public static function productSpec(): array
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

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>
     */
    public static function categorySpec(): array
    {
        return [
            self::text('title', (string) __('admin.fields.title'), 120),
            self::textarea('excerpt', (string) __('admin.fields.description'), 2),
        ];
    }

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>
     */
    public static function caseSpec(): array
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

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>
     */
    public static function linkSpec(): array
    {
        return [
            self::text('title', (string) __('admin.fields.title'), 120),
        ];
    }

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>
     */
    public static function profileSpec(): array
    {
        return [
            self::text('address', (string) __('admin.cms.address'), 255),
            self::text('hours', (string) __('admin.cms.hours'), 120),
            self::text('wechat', (string) __('admin.cms.wechat'), 80),
            self::textarea('about_lead', (string) __('admin.cms.about_lead'), 6),
            self::stats('stats', (string) __('admin.cms.stats')),
        ];
    }

    /** @return list<string> 当前启用、且不是默认语言的译文 Tab。 */
    public static function tabLocales(): array
    {
        $default = FrontLocale::defaultCode();
        $locales = [];
        foreach (FrontLocale::publicCodes() as $code) {
            if (! is_string($code) || $code === '' || $code === $default || ! FrontLocale::isSupported($code)) {
                continue;
            }
            if (! in_array($code, $locales, true)) {
                $locales[] = $code;
            }
        }

        return $locales;
    }

    /**
     * @param  list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>|string  $spec
     */
    public static function section(array|string $spec): Section
    {
        $tabs = [];
        foreach (self::tabLocales() as $locale) {
            $tabs[] = Tab::make(FrontLocale::label($locale))
                ->schema($spec === self::SPEC_LANDING
                    ? self::landingLocaleSchema($locale)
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
        $i18n = self::normalizeI18n($data['i18n'] ?? null);
        $copy = [];

        foreach (self::tabLocales() as $locale) {
            $row = is_array($i18n[$locale] ?? null) ? $i18n[$locale] : [];
            if ($spec === self::SPEC_LANDING) {
                $copy[$locale] = self::unpackLandingLocale($row);
                continue;
            }

            $fields = [];
            foreach (is_array($spec) ? $spec : [] as $field) {
                $name = $field['name'];
                if ($name === 'stats_text') {
                    $fields['stats_text'] = self::statsToText($row['stats'] ?? null);
                    continue;
                }
                if ($name === 'stats' || ($field['type'] ?? '') === 'stats') {
                    $fields[$name] = self::normalizeStats($row['stats'] ?? null);
                    continue;
                }
                $fields[$name] = $row[$name] ?? null;
            }
            $copy[$locale] = $fields;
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
        $existingI18n = self::normalizeI18n($existing ?? ($data['i18n'] ?? null));
        $copy = is_array($data['locale_copy'] ?? null) ? $data['locale_copy'] : [];
        $visible = self::tabLocales();
        $default = FrontLocale::defaultCode();
        $i18n = [];

        foreach ($existingI18n as $locale => $row) {
            if (! is_string($locale) || ! is_array($row) || $locale === $default) {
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
                    $zh['stats'] = self::textToStats((string) ($data['stats_text'] ?? ''));
                    continue;
                }
                if ($name === 'stats' || ($field['type'] ?? '') === 'stats') {
                    $zh['stats'] = self::normalizeStats($data[$name] ?? null);
                    continue;
                }
                if (array_key_exists($name, $data)) {
                    $zh[$name] = $data[$name];
                }
            }
        }
        if (! in_array($default, $visible, true)) {
            $i18n[$default] = self::cleanLocaleRow($zh);
        }

        foreach ($visible as $locale) {
            if ($locale === $default || ! array_key_exists($locale, $copy)) {
                continue;
            }
            $prev = is_array($existingI18n[$locale] ?? null) ? $existingI18n[$locale] : [];
            $input = is_array($copy[$locale] ?? null) ? $copy[$locale] : [];
            $row = $spec === self::SPEC_LANDING
                ? self::packLandingLocale($input, $prev)
                : self::packSimpleLocale($input, $prev, is_array($spec) ? $spec : []);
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

    /**
     * @return array{name: string, type: string, label: string, max?: int}
     */
    private static function text(string $name, string $label, int $max): array
    {
        return ['name' => $name, 'type' => 'text', 'label' => $label, 'max' => $max];
    }

    /**
     * @return array{name: string, type: string, label: string, rows: int, helper?: string}
     */
    private static function textarea(string $name, string $label, int $rows, ?string $helper = null): array
    {
        $field = ['name' => $name, 'type' => 'textarea', 'label' => $label, 'rows' => $rows];
        if ($helper !== null) {
            $field['helper'] = $helper;
        }

        return $field;
    }

    /**
     * @return array{name: string, type: string, label: string}
     */
    private static function rich(string $name, string $label): array
    {
        return ['name' => $name, 'type' => 'rich', 'label' => $label];
    }

    /**
     * @return array{name: string, type: string, label: string}
     */
    private static function stats(string $name, string $label): array
    {
        return ['name' => $name, 'type' => 'stats', 'label' => $label];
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
                'textarea' => Textarea::make($path)
                    ->rows($field['rows'] ?? 3)
                    ->columnSpanFull(),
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

    /**
     * @return list<Section>
     */
    private static function landingLocaleSchema(string $locale): array
    {
        $p = 'locale_copy.'.$locale;

        return [
            Section::make()->columns(2)->schema([
                TextInput::make($p.'.title')->label(__('admin.fields.title'))->maxLength(180),
                TextInput::make($p.'.seo_title')->label(__('admin.fields.seo_title'))->maxLength(80),
                TextInput::make($p.'.seo_description')->label(__('admin.fields.seo_description'))->maxLength(180)->columnSpanFull(),
            ]),
            Section::make(__('admin.landing.hero'))->columns(2)->schema([
                TextInput::make($p.'.blocks.hero.kicker')->label(__('admin.landing.kicker'))->maxLength(80),
                TextInput::make($p.'.blocks.hero.headline')->label(__('admin.landing.headline'))->maxLength(180),
                Textarea::make($p.'.blocks.hero.lead')->label(__('admin.landing.lead'))->rows(3)->columnSpanFull(),
                TextInput::make($p.'.blocks.hero.cta_primary')->label(__('admin.landing.cta_primary'))->maxLength(40),
                TextInput::make($p.'.blocks.hero.cta_secondary')->label(__('admin.landing.cta_secondary'))->maxLength(40),
            ]),
            Section::make(__('admin.landing.stats'))->schema([
                Repeater::make($p.'.blocks.stats')
                    ->label(__('admin.landing.stats'))
                    ->schema([
                        TextInput::make('value')->label(__('admin.landing.stat_value'))->maxLength(40),
                        TextInput::make('label')->label(__('admin.landing.stat_label'))->maxLength(80),
                    ])
                    ->columns(2)
                    ->defaultItems(0),
            ]),
            Section::make(__('admin.landing.features'))->schema([
                TextInput::make($p.'.blocks.features_title')->label(__('admin.fields.title'))->maxLength(120),
                Repeater::make($p.'.blocks.features')
                    ->label(__('admin.landing.features'))
                    ->schema([
                        TextInput::make('title')->label(__('admin.fields.title'))->maxLength(80),
                        Textarea::make('text')->label(__('admin.fields.description'))->rows(2),
                    ])
                    ->defaultItems(0)
                    ->columns(2),
            ]),
            Section::make(__('admin.landing.process'))->schema([
                TextInput::make($p.'.blocks.process_title')->label(__('admin.fields.title'))->maxLength(120),
                Repeater::make($p.'.blocks.process')
                    ->label(__('admin.landing.process'))
                    ->schema([
                        TextInput::make('title')->label(__('admin.fields.title'))->maxLength(80),
                        Textarea::make('text')->label(__('admin.fields.description'))->rows(2),
                    ])
                    ->columns(2)
                    ->defaultItems(0),
            ]),
            Section::make(__('admin.landing.gallery'))->schema([
                TextInput::make($p.'.blocks.gallery_title')->label(__('admin.fields.title'))->maxLength(120),
                Repeater::make($p.'.blocks.gallery')
                    ->label(__('admin.landing.gallery'))
                    ->schema([
                        TextInput::make('caption')->label(__('admin.landing.caption'))->maxLength(120),
                    ])
                    ->defaultItems(0),
            ]),
            Section::make(__('admin.landing.cases'))->schema([
                TextInput::make($p.'.blocks.cases_title')->label(__('admin.fields.title'))->maxLength(120),
                Repeater::make($p.'.blocks.cases')
                    ->label(__('admin.landing.cases'))
                    ->schema([
                        TextInput::make('title')->label(__('admin.fields.title'))->maxLength(80),
                        Textarea::make('text')->label(__('admin.fields.description'))->rows(2),
                        TextInput::make('name')->label(__('admin.fields.name'))->maxLength(80),
                        TextInput::make('role')->label(__('admin.landing.role'))->maxLength(80),
                    ])
                    ->columns(2)
                    ->defaultItems(0),
            ]),
            Section::make(__('admin.landing.faq'))->schema([
                TextInput::make($p.'.blocks.faq_title')->label(__('admin.fields.title'))->maxLength(120),
                Repeater::make($p.'.blocks.faq')
                    ->label(__('admin.landing.faq'))
                    ->schema([
                        TextInput::make('q')->label(__('admin.landing.faq_q'))->maxLength(160),
                        Textarea::make('a')->label(__('admin.landing.faq_a'))->rows(2),
                    ])
                    ->defaultItems(0),
            ]),
            Section::make(__('admin.landing.form'))->columns(2)->schema([
                TextInput::make($p.'.blocks.form.title')->label(__('admin.landing.form_title'))->maxLength(80),
                TextInput::make($p.'.blocks.cta.band')->label(__('admin.landing.cta_band'))->maxLength(160)->columnSpanFull(),
                TextInput::make($p.'.blocks.cta.button')->label(__('admin.landing.cta_button'))->maxLength(40),
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function normalizeI18n(mixed $value): array
    {
        if (is_string($value) && trim($value) !== '') {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($value)) {
            return [];
        }

        $out = [];
        foreach ($value as $locale => $row) {
            if (! is_string($locale) || ! is_array($row)) {
                continue;
            }
            $out[$locale] = $row;
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function unpackLandingLocale(array $row): array
    {
        $blocks = self::landingBlocksFromRow($row);

        return [
            'title' => $row['title'] ?? null,
            'seo_title' => $row['seo_title'] ?? null,
            'seo_description' => $row['seo_description'] ?? null,
            'blocks' => $blocks,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function landingBlocksFromRow(array $row): array
    {
        $blocks = is_array($row['blocks'] ?? null) ? $row['blocks'] : [];
        if ($blocks === []) {
            foreach (['hero', 'stats', 'features_title', 'features', 'process_title', 'process', 'gallery_title', 'gallery', 'cases_title', 'cases', 'faq_title', 'faq', 'form', 'cta'] as $key) {
                if (array_key_exists($key, $row)) {
                    $blocks[$key] = $row[$key];
                }
            }
        }

        if (isset($blocks['form']) && is_string($blocks['form'])) {
            $blocks['form'] = ['enabled' => true, 'title' => $blocks['form']];
        }
        if ((! isset($blocks['form']) || ! is_array($blocks['form'])) && isset($row['form']) && is_string($row['form'])) {
            $blocks['form'] = ['enabled' => true, 'title' => $row['form']];
        }
        if (isset($row['button']) && (! isset($blocks['cta']) || ! is_array($blocks['cta']) || ! filled($blocks['cta']['button'] ?? null))) {
            $cta = is_array($blocks['cta'] ?? null) ? $blocks['cta'] : [];
            $cta['button'] = $row['button'];
            $blocks['cta'] = $cta;
        }

        return $blocks;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $prev
     * @param  list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>  $spec
     * @return array<string, mixed>
     */
    private static function packSimpleLocale(array $input, array $prev, array $spec): array
    {
        $row = $prev;
        foreach ($spec as $field) {
            $name = $field['name'];
            if ($name === 'stats_text') {
                if (! array_key_exists('stats_text', $input)) {
                    continue;
                }
                $stats = self::textToStats((string) ($input['stats_text'] ?? ''));
                if ($stats === []) {
                    unset($row['stats']);
                } else {
                    $row['stats'] = $stats;
                }
                continue;
            }
            if ($name === 'stats' || ($field['type'] ?? '') === 'stats') {
                if (! array_key_exists($name, $input)) {
                    continue;
                }
                $stats = self::normalizeStats($input[$name] ?? null);
                if ($stats === []) {
                    unset($row['stats']);
                } else {
                    $row['stats'] = $stats;
                }
                continue;
            }
            if (! array_key_exists($name, $input)) {
                continue;
            }
            $value = $input[$name];
            if (self::blank($value)) {
                unset($row[$name]);
            } else {
                $row[$name] = $value;
            }
        }

        return self::cleanLocaleRow($row);
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $prev
     * @return array<string, mixed>
     */
    private static function packLandingLocale(array $input, array $prev): array
    {
        $prevBlocks = self::landingBlocksFromRow($prev);
        $inputBlocks = is_array($input['blocks'] ?? null) ? $input['blocks'] : [];
        $blocks = $prevBlocks;

        foreach (['features_title', 'process_title', 'gallery_title', 'cases_title', 'faq_title'] as $key) {
            if (self::blank($inputBlocks[$key] ?? null)) {
                unset($blocks[$key]);
            } else {
                $blocks[$key] = $inputBlocks[$key];
            }
        }

        $hero = is_array($blocks['hero'] ?? null) ? $blocks['hero'] : [];
        $inputHero = is_array($inputBlocks['hero'] ?? null) ? $inputBlocks['hero'] : [];
        foreach (['kicker', 'headline', 'lead', 'cta_primary', 'cta_secondary'] as $key) {
            if (self::blank($inputHero[$key] ?? null)) {
                unset($hero[$key]);
            } else {
                $hero[$key] = $inputHero[$key];
            }
        }
        if ($hero === []) {
            unset($blocks['hero']);
        } else {
            $blocks['hero'] = $hero;
        }

        foreach (['stats', 'features', 'process', 'gallery', 'cases', 'faq'] as $listKey) {
            $items = self::listItems($inputBlocks[$listKey] ?? null);
            $prevItems = self::listItems($prevBlocks[$listKey] ?? null);
            if ($items === []) {
                unset($blocks[$listKey]);
                continue;
            }
            foreach ($items as $i => $item) {
                if (! is_array($item)) {
                    continue;
                }
                if (! filled($item['image'] ?? null) && filled($prevItems[$i]['image'] ?? null)) {
                    $item['image'] = $prevItems[$i]['image'];
                }
                $items[$i] = $item;
            }
            $blocks[$listKey] = $items;
        }

        $form = is_array($blocks['form'] ?? null) ? $blocks['form'] : [];
        $inputForm = is_array($inputBlocks['form'] ?? null) ? $inputBlocks['form'] : [];
        if (self::blank($inputForm['title'] ?? null)) {
            unset($form['title']);
        } else {
            $form['title'] = $inputForm['title'];
        }
        if ($form === []) {
            unset($blocks['form']);
        } else {
            $blocks['form'] = $form;
        }

        $cta = is_array($blocks['cta'] ?? null) ? $blocks['cta'] : [];
        $inputCta = is_array($inputBlocks['cta'] ?? null) ? $inputBlocks['cta'] : [];
        foreach (['band', 'button'] as $key) {
            if (self::blank($inputCta[$key] ?? null)) {
                unset($cta[$key]);
            } else {
                $cta[$key] = $inputCta[$key];
            }
        }
        if ($cta === []) {
            unset($blocks['cta']);
        } else {
            $blocks['cta'] = $cta;
        }

        $row = $prev;
        unset($row['hero'], $row['features'], $row['form'], $row['button']);
        foreach (['title', 'seo_title', 'seo_description'] as $key) {
            if (self::blank($input[$key] ?? null)) {
                unset($row[$key]);
            } else {
                $row[$key] = $input[$key];
            }
        }
        if (self::landingBlocksBlank($blocks)) {
            unset($row['blocks']);
        } else {
            $row['blocks'] = $blocks;
        }

        return self::cleanLocaleRow($row);
    }

    /**
     * @param  array<string, mixed>  $blocks
     */
    private static function landingBlocksBlank(array $blocks): bool
    {
        foreach ($blocks as $value) {
            if (! self::blank($value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function listItems(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $items = [];
        foreach ($value as $item) {
            if (! is_array($item) || self::blank($item)) {
                continue;
            }
            $items[] = $item;
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function cleanLocaleRow(array $row): array
    {
        $out = [];
        foreach ($row as $key => $value) {
            if (! is_string($key) || self::blank($value)) {
                continue;
            }
            $out[$key] = $value;
        }

        return $out;
    }

    public static function blank(mixed $value): bool
    {
        if ($value === null || $value === '' || $value === []) {
            return true;
        }
        if (is_string($value)) {
            $text = trim(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            return $text === '';
        }
        if (! is_array($value)) {
            return false;
        }
        foreach ($value as $item) {
            if (! self::blank($item)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function normalizeStats(mixed $stats): array
    {
        if (is_string($stats)) {
            return self::textToStats($stats);
        }
        if (! is_array($stats)) {
            return [];
        }

        $items = [];
        foreach ($stats as $row) {
            if (! is_array($row)) {
                continue;
            }
            $value = trim((string) ($row['value'] ?? ''));
            $label = trim((string) ($row['label'] ?? ''));
            if ($value === '' && $label === '') {
                continue;
            }
            $items[] = ['value' => $value, 'label' => $label];
        }

        return $items;
    }

    public static function statsToText(mixed $stats): string
    {
        if (is_string($stats) && $stats !== '') {
            $decoded = json_decode($stats, true);
            $stats = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($stats)) {
            return '';
        }

        $lines = [];
        foreach ($stats as $row) {
            if (! is_array($row)) {
                continue;
            }
            $lines[] = trim((string) ($row['value'] ?? '')).' | '.trim((string) ($row['label'] ?? ''));
        }

        return implode("\n", $lines);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function textToStats(string $text): array
    {
        $items = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            [$value, $label] = array_pad(explode('|', $line, 2), 2, '');
            $items[] = ['value' => trim($value), 'label' => trim($label)];
        }

        return $items;
    }
}
