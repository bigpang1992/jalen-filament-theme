<?php

declare(strict_types=1);

namespace App\Filament\Support\I18n;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

/**
 * 落地页 blocks 结构的多语言表单 Schema 与打包/解包适配器。
 */
final class LandingI18nAdapter
{
    /** @return list<Section> */
    public static function schema(string $locale): array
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
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function unpack(array $row): array
    {
        return [
            'title' => $row['title'] ?? null,
            'seo_title' => $row['seo_title'] ?? null,
            'seo_description' => $row['seo_description'] ?? null,
            'blocks' => self::blocksFromRow($row),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function blocksFromRow(array $row): array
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
     * @return array<string, mixed>
     */
    public static function pack(array $input, array $prev): array
    {
        $prevBlocks = self::blocksFromRow($prev);
        $inputBlocks = is_array($input['blocks'] ?? null) ? $input['blocks'] : [];
        $blocks = $prevBlocks;

        foreach (['features_title', 'process_title', 'gallery_title', 'cases_title', 'faq_title'] as $key) {
            if (I18nPayloadCodec::blank($inputBlocks[$key] ?? null)) {
                unset($blocks[$key]);
            } else {
                $blocks[$key] = $inputBlocks[$key];
            }
        }

        self::mergeSubObject($blocks, $inputBlocks, 'hero', ['kicker', 'headline', 'lead', 'cta_primary', 'cta_secondary']);
        self::mergeLists($blocks, $inputBlocks, $prevBlocks);
        self::mergeSubObject($blocks, $inputBlocks, 'form', ['title']);
        self::mergeSubObject($blocks, $inputBlocks, 'cta', ['band', 'button']);

        $row = $prev;
        unset($row['hero'], $row['features'], $row['form'], $row['button']);
        foreach (['title', 'seo_title', 'seo_description'] as $key) {
            if (I18nPayloadCodec::blank($input[$key] ?? null)) {
                unset($row[$key]);
            } else {
                $row[$key] = $input[$key];
            }
        }

        if (self::allBlank($blocks)) {
            unset($row['blocks']);
        } else {
            $row['blocks'] = $blocks;
        }

        return I18nPayloadCodec::cleanLocaleRow($row);
    }

    /**
     * @param  array<string, mixed>  $blocks
     * @param  array<string, mixed>  $inputBlocks
     * @param  list<string>  $keys
     */
    private static function mergeSubObject(array &$blocks, array $inputBlocks, string $section, array $keys): void
    {
        $target = is_array($blocks[$section] ?? null) ? $blocks[$section] : [];
        $source = is_array($inputBlocks[$section] ?? null) ? $inputBlocks[$section] : [];
        foreach ($keys as $key) {
            if (I18nPayloadCodec::blank($source[$key] ?? null)) {
                unset($target[$key]);
            } else {
                $target[$key] = $source[$key];
            }
        }
        if ($target === []) {
            unset($blocks[$section]);
        } else {
            $blocks[$section] = $target;
        }
    }

    /**
     * @param  array<string, mixed>  $blocks
     * @param  array<string, mixed>  $inputBlocks
     * @param  array<string, mixed>  $prevBlocks
     */
    private static function mergeLists(array &$blocks, array $inputBlocks, array $prevBlocks): void
    {
        foreach (['stats', 'features', 'process', 'gallery', 'cases', 'faq'] as $listKey) {
            $items = self::listItems($inputBlocks[$listKey] ?? null);
            $prevItems = self::listItems($prevBlocks[$listKey] ?? null);
            if ($items === []) {
                unset($blocks[$listKey]);
                continue;
            }
            foreach ($items as $i => $item) {
                if (! filled($item['image'] ?? null) && filled($prevItems[$i]['image'] ?? null)) {
                    $item['image'] = $prevItems[$i]['image'];
                }
                $items[$i] = $item;
            }
            $blocks[$listKey] = $items;
        }
    }

    /** @param  array<string, mixed>  $blocks */
    private static function allBlank(array $blocks): bool
    {
        foreach ($blocks as $value) {
            if (! I18nPayloadCodec::blank($value)) {
                return false;
            }
        }

        return true;
    }

    /** @return list<array<string, mixed>> */
    private static function listItems(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $items = [];
        foreach ($value as $item) {
            if (! is_array($item) || I18nPayloadCodec::blank($item)) {
                continue;
            }
            $items[] = $item;
        }

        return $items;
    }
}
