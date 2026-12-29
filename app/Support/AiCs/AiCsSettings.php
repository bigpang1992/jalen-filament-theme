<?php

declare(strict_types=1);

namespace App\Support\AiCs;

use App\Models\AiCs\AiCsSetting;
use App\Support\FrontLocale;
use App\Support\TableExists;
use Illuminate\Support\Once;

final class AiCsSettings
{
    public static function current(): AiCsSetting
    {
        return once(static function (): AiCsSetting {
            if (! TableExists::has('ai_cs_settings')) {
                return new AiCsSetting([
                    'enabled' => true,
                    'allow_order_lookup' => true,
                    'welcome' => [],
                ]);
            }

            $row = AiCsSetting::query()->first();
            if ($row instanceof AiCsSetting) {
                return $row;
            }

            return AiCsSetting::query()->create([
                'enabled' => true,
                'allow_order_lookup' => true,
                'welcome' => [],
            ]);
        });
    }

    public static function enabled(): bool
    {
        return (bool) self::current()->enabled;
    }

    public static function allowOrderLookup(): bool
    {
        return (bool) self::current()->allow_order_lookup;
    }

    public static function welcome(?string $locale = null): string
    {
        $locale = FrontLocale::normalize($locale ?? app()->getLocale());
        $welcome = self::current()->welcome;
        if (is_array($welcome)) {
            $text = $welcome[$locale] ?? $welcome[FrontLocale::DEFAULT] ?? null;
            if (is_string($text) && trim($text) !== '') {
                return trim($text);
            }
        }

        return (string) __('front_ai_cs.welcome');
    }

    /** @param  array<string, mixed>  $data */
    public static function save(array $data): AiCsSetting
    {
        $row = self::current();
        if (! $row->exists) {
            $row = AiCsSetting::query()->first() ?? new AiCsSetting;
        }

        $welcome = [];
        foreach (FrontLocale::codes() as $code) {
            $text = trim((string) ($data['welcome_'.$code] ?? ''));
            if ($text !== '') {
                $welcome[$code] = mb_substr($text, 0, 240);
            }
        }

        $row->fill([
            'enabled' => (bool) ($data['enabled'] ?? false),
            'allow_order_lookup' => (bool) ($data['allow_order_lookup'] ?? false),
            'welcome' => $welcome,
        ]);
        $row->save();
        Once::flush();

        return $row;
    }
}
