<?php

namespace Jalen\FilamentTheme;

/**
 * 第五套人民币纸币主色库（1～100 元）。
 *
 * 主色调依据中国人民银行公开说明：1 橄榄绿 / 5 紫 / 10 蓝黑 / 20 棕 / 50 绿（偏青）/ 100 红。
 * hex 为可落地 UI 近似值，非印钞专色；scale 供 Filament Panel::colors() 使用。
 */
final class RmbColors
{
    public const CNY_1 = 'cny1';

    public const CNY_5 = 'cny5';

    public const CNY_10 = 'cny10';

    public const CNY_20 = 'cny20';

    public const CNY_50 = 'cny50';

    public const CNY_100 = 'cny100';

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::notes());
    }

    /**
     * @return array<string, array{
     *     code: string,
     *     face: int,
     *     label: string,
     *     tone: string,
     *     motif: string,
     *     edition: string,
     *     primary: string,
     *     primary_deep: string,
     *     primary_soft: string,
     *     accent: string,
     *     stage: string,
     *     paper: string,
     *     scale: array<int, string>
     * }>
     */
    public static function notes(): array
    {
        return [
            self::CNY_1 => [
                'code' => self::CNY_1,
                'face' => 1,
                'label' => '1 元',
                'tone' => '橄榄绿色',
                'motif' => '兰花 · 三潭印月',
                'edition' => '2019',
                'primary' => '#6F7F3A',
                'primary_deep' => '#4E5A28',
                'primary_soft' => '#9AAA62',
                'accent' => '#C6B15A',
                'stage' => '#161A10',
                'paper' => '#F4F3E8',
                'scale' => self::scaleFromHex('#6F7F3A'),
            ],
            self::CNY_5 => [
                'code' => self::CNY_5,
                'face' => 5,
                'label' => '5 元',
                'tone' => '紫色',
                'motif' => '水仙 · 泰山',
                'edition' => '2020',
                'primary' => '#6E4FA3',
                'primary_deep' => '#4E3878',
                'primary_soft' => '#9A7FCB',
                'accent' => '#C9A8E6',
                'stage' => '#16101F',
                'paper' => '#F5F0F8',
                'scale' => self::scaleFromHex('#6E4FA3'),
            ],
            self::CNY_10 => [
                'code' => self::CNY_10,
                'face' => 10,
                'label' => '10 元',
                'tone' => '蓝黑色',
                'motif' => '月季 · 长江三峡夔门',
                'edition' => '2019',
                'primary' => '#1F4F8C',
                'primary_deep' => '#163A68',
                'primary_soft' => '#4F7BB5',
                'accent' => '#6EB3D9',
                'stage' => '#0E1622',
                'paper' => '#EEF3F8',
                'scale' => self::scaleFromHex('#1F4F8C'),
            ],
            self::CNY_20 => [
                'code' => self::CNY_20,
                'face' => 20,
                'label' => '20 元',
                'tone' => '棕色',
                'motif' => '荷花 · 桂林山水',
                'edition' => '2019',
                'primary' => '#9A6438',
                'primary_deep' => '#6E4324',
                'primary_soft' => '#C9956A',
                'accent' => '#C6A35A',
                'stage' => '#17110D',
                'paper' => '#F6F0E6',
                'scale' => self::scaleFromHex('#9A6438'),
            ],
            self::CNY_50 => [
                'code' => self::CNY_50,
                'face' => 50,
                'label' => '50 元',
                'tone' => '绿色（偏青）',
                'motif' => '菊花 · 布达拉宫',
                'edition' => '2019',
                'primary' => '#1A8A6A',
                'primary_deep' => '#12634C',
                'primary_soft' => '#4FB894',
                'accent' => '#7AD4B5',
                'stage' => '#0E1A16',
                'paper' => '#EEF7F3',
                'scale' => self::scaleFromHex('#1A8A6A'),
            ],
            self::CNY_100 => [
                'code' => self::CNY_100,
                'face' => 100,
                'label' => '100 元',
                'tone' => '红色',
                'motif' => '梅花 · 人民大会堂',
                'edition' => '2015',
                'primary' => '#C0392B',
                'primary_deep' => '#8E2A20',
                'primary_soft' => '#E06B5C',
                'accent' => '#D4A84B',
                'stage' => '#1A100F',
                'paper' => '#F8F0EE',
                'scale' => self::scaleFromHex('#C0392B'),
            ],
        ];
    }

    /**
     * @return array{
     *     code: string,
     *     face: int,
     *     label: string,
     *     tone: string,
     *     motif: string,
     *     edition: string,
     *     primary: string,
     *     primary_deep: string,
     *     primary_soft: string,
     *     accent: string,
     *     stage: string,
     *     paper: string,
     *     scale: array<int, string>
     * }|null
     */
    public static function note(string $code): ?array
    {
        return self::notes()[$code] ?? null;
    }

    public static function normalize(string $code): string
    {
        return array_key_exists($code, self::notes()) ? $code : self::CNY_20;
    }

    /**
     * Filament Panel::colors() 的 primary 色阶。
     *
     * @return array<int, string>
     */
    public static function filamentPrimary(string $code): array
    {
        return self::note(self::normalize($code))['scale'];
    }

    /**
     * @return array{
     *     primary: array<int, string>,
     *     gray: array<int, string>,
     *     success: array<int, string>,
     *     warning: array<int, string>,
     *     danger: array<int, string>,
     *     info: array<int, string>
     * }
     */
    public static function filamentColors(string $code = self::CNY_20): array
    {
        return SoftCompactColors::filamentColors($code);
    }

    /**
     * 由主色生成 50～950 近似色阶（HSL 明度推演，够 UI 用）。
     *
     * @return array<int, string>
     */
    public static function scaleFromHex(string $hex): array
    {
        [$h, $s, $l] = self::hexToHsl($hex);

        $steps = [
            50 => 0.96,
            100 => 0.92,
            200 => 0.84,
            300 => 0.74,
            400 => 0.64,
            500 => max(0.42, min(0.58, $l)),
            600 => 0.45,
            700 => 0.38,
            800 => 0.30,
            900 => 0.24,
            950 => 0.16,
        ];

        $out = [];

        foreach ($steps as $key => $light) {
            $sat = $key <= 100 ? max(0.18, $s * 0.45) : ($key >= 800 ? max(0.22, $s * 0.85) : $s);
            $out[$key] = self::hslToHex($h, $sat, $light);
        }

        $out[500] = strtoupper($hex);
        $out[600] = self::hslToHex($h, min(1, $s * 1.02), max(0.36, $l * 0.88));

        return $out;
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    private static function hexToHsl(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;

        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;

        if ($max === $min) {
            return [0.0, 0.0, $l];
        }

        $d = $max - $min;
        $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);

        $h = match ($max) {
            $r => (($g - $b) / $d) + ($g < $b ? 6 : 0),
            $g => (($b - $r) / $d) + 2,
            default => (($r - $g) / $d) + 4,
        };
        $h /= 6;

        return [$h * 360, $s, $l];
    }

    private static function hslToHex(float $h, float $s, float $l): string
    {
        $h = fmod(fmod($h, 360.0) + 360.0, 360.0) / 360.0;
        $s = max(0, min(1, $s));
        $l = max(0, min(1, $l));

        if ($s == 0.0) {
            $v = (int) round($l * 255);

            return sprintf('#%02X%02X%02X', $v, $v, $v);
        }

        $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
        $p = 2 * $l - $q;

        $r = self::hueToRgb($p, $q, $h + 1 / 3);
        $g = self::hueToRgb($p, $q, $h);
        $b = self::hueToRgb($p, $q, $h - 1 / 3);

        return sprintf(
            '#%02X%02X%02X',
            (int) round($r * 255),
            (int) round($g * 255),
            (int) round($b * 255),
        );
    }

    private static function hueToRgb(float $p, float $q, float $t): float
    {
        if ($t < 0) {
            $t += 1;
        }
        if ($t > 1) {
            $t -= 1;
        }
        if ($t < 1 / 6) {
            return $p + ($q - $p) * 6 * $t;
        }
        if ($t < 1 / 2) {
            return $q;
        }
        if ($t < 2 / 3) {
            return $p + ($q - $p) * (2 / 3 - $t) * 6;
        }

        return $p;
    }
}
