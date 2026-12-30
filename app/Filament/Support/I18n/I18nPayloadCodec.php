<?php

declare(strict_types=1);

namespace App\Filament\Support\I18n;

/**
 * 多语言 JSON 载荷与统计行编解码器。
 */
final class I18nPayloadCodec
{
    /** @return array<string, mixed> */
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
     * @param  list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>  $spec
     * @return array<string, mixed>
     */
    public static function unpackSimple(array $row, array $spec): array
    {
        $fields = [];
        foreach ($spec as $field) {
            $name = $field['name'];
            if ($name === 'stats_text') {
                $fields['stats_text'] = self::statsToText($row['stats'] ?? null);
                continue;
            }
            if ($name === 'stats' || $field['type'] === 'stats') {
                $fields[$name] = self::normalizeStats($row['stats'] ?? null);
                continue;
            }
            $fields[$name] = $row[$name] ?? null;
        }

        return $fields;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $prev
     * @param  list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>  $spec
     * @return array<string, mixed>
     */
    public static function packSimple(array $input, array $prev, array $spec): array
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
            if ($name === 'stats' || $field['type'] === 'stats') {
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
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function cleanLocaleRow(array $row): array
    {
        $out = [];
        foreach ($row as $key => $value) {
            if (self::blank($value)) {
                continue;
            }
            $out[(string) $key] = $value;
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

    /** @return list<array{value: string, label: string}> */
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

    /** @return list<array{value: string, label: string}> */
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
