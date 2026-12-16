<?php

namespace Jalen\FilamentTheme;

use Filament\Support\Colors\Color;

/**
 * Soft+Compact 色板：暖纸灰 + 人民币主色（默认 20 元棕色）。
 *
 * 切换面额：SoftCompactColors::filamentColors(RmbColors::CNY_100)。
 */
final class SoftCompactColors
{
    /**
     * 暖纸灰（hue ≈ 70–82），贴近纸币底纹纸感。
     *
     * @var array<int, string>
     */
    public const Gray = [
        50 => 'oklch(0.982 0.010 81.800)',
        100 => 'oklch(0.950 0.016 82.800)',
        200 => 'oklch(0.910 0.020 77.300)',
        300 => 'oklch(0.869 0.025 79.700)',
        400 => 'oklch(0.709 0.020 75.000)',
        500 => 'oklch(0.553 0.020 75.000)',
        600 => 'oklch(0.444 0.014 71.700)',
        700 => 'oklch(0.374 0.014 76.400)',
        800 => 'oklch(0.268 0.011 67.400)',
        900 => 'oklch(0.216 0.012 67.300)',
        950 => 'oklch(0.147 0.010 52.900)',
    ];

    /**
     * 默认主色色阶（20 元棕色，真源 RmbColors）。
     *
     * @return array<int, string>
     */
    public static function primaryScale(): array
    {
        return RmbColors::filamentPrimary(RmbColors::CNY_20);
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
    public static function filamentColors(?string $rmbCode = null): array
    {
        return [
            'primary' => RmbColors::filamentPrimary($rmbCode ?? RmbColors::CNY_20),
            'gray' => self::Gray,
            'success' => Color::Emerald,
            'warning' => Color::Amber,
            'danger' => Color::Rose,
            'info' => Color::Sky,
        ];
    }

    /**
     * Soft+Compact 桥接 token：保留 --jalen-teal-* 变量名，值来自当前人民币主色（默认 CNY_20）。
     * 供 dashboard / catalog / form-pickers 等旧选择器在未加载 Dcat tokens 时跟随 Panel primary。
     *
     * @return array<string, string>
     */
    public static function jalenBridgeTokens(?string $rmbCode = null): array
    {
        $note = RmbColors::notes()[RmbColors::normalize($rmbCode ?? RmbColors::CNY_20)];
        $scale = $note['scale'];
        $primary = $note['primary'];
        $rgb = DcatColors::hexToRgbList($primary);

        return [
            '--jalen-chalk' => self::Gray[100],
            '--jalen-paper' => '#ffffff',
            '--jalen-graphite' => self::Gray[800],
            '--jalen-ink' => self::Gray[900],
            '--jalen-muted' => self::Gray[500],
            '--jalen-line' => self::Gray[200],
            '--jalen-teal-300' => $scale[300],
            '--jalen-teal-400' => $scale[400],
            '--jalen-teal-500' => $primary,
            '--jalen-teal-600' => $scale[600],
            '--jalen-teal-700' => $scale[700],
            '--jalen-teal-rgb' => $rgb,
            '--jalen-on-teal' => '#ffffff',
            '--jalen-radius-card' => '1rem',
            '--jalen-radius-ctl' => '0.75rem',
            '--jalen-shadow' => '0 1px 2px -1px rgb(60 45 32 / 0.07), 0 2px 6px -2px rgb(60 45 32 / 0.07)',
            '--jalen-status-ok' => Color::Emerald[500],
            '--jalen-status-ok-soft' => 'color-mix(in oklab, '.Color::Emerald[500].' 14%, transparent)',
            '--jalen-status-warn' => Color::Amber[500],
            '--jalen-status-warn-soft' => 'color-mix(in oklab, '.Color::Amber[500].' 14%, transparent)',
            '--jalen-status-danger' => Color::Rose[500],
            '--jalen-status-danger-soft' => 'color-mix(in oklab, '.Color::Rose[500].' 14%, transparent)',
            '--jalen-status-info' => Color::Sky[500],
            '--jalen-status-info-soft' => 'color-mix(in oklab, '.Color::Sky[500].' 14%, transparent)',
            '--jalen-dark-bg' => self::Gray[900],
            '--jalen-dark-sidebar' => self::Gray[950],
            '--jalen-dark-card' => self::Gray[900],
            '--jalen-dark-elevated' => self::Gray[800],
            '--jalen-dark-input' => self::Gray[950],
            '--jalen-dark-text' => self::Gray[100],
            '--jalen-dark-muted' => self::Gray[400],
            '--jalen-dark-faint' => self::Gray[500],
            '--jalen-dark-line' => 'rgb(255 255 255 / 0.1)',
            '--jalen-dark-teal' => $scale[400],
            '--jalen-dark-teal-soft' => $primary,
            '--jalen-dark-teal-glow' => DcatColors::alpha($primary, 0.22),
            '--jalen-dark-teal-rgb' => $rgb,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function jalenDarkBridgeTokens(?string $rmbCode = null): array
    {
        $note = RmbColors::notes()[RmbColors::normalize($rmbCode ?? RmbColors::CNY_20)];
        $scale = $note['scale'];
        $primary = $note['primary'];
        $rgb = DcatColors::hexToRgbList($primary);

        return [
            '--jalen-teal-300' => $scale[300],
            '--jalen-teal-400' => $scale[400],
            '--jalen-teal-500' => $primary,
            '--jalen-teal-600' => $scale[600],
            '--jalen-teal-700' => $scale[700],
            '--jalen-teal-rgb' => $rgb,
            '--jalen-on-teal' => self::Gray[50],
            '--jalen-status-ok' => Color::Emerald[400],
            '--jalen-status-ok-soft' => 'color-mix(in oklab, '.Color::Emerald[500].' 18%, transparent)',
            '--jalen-status-warn' => Color::Amber[400],
            '--jalen-status-warn-soft' => 'color-mix(in oklab, '.Color::Amber[500].' 18%, transparent)',
            '--jalen-status-danger' => Color::Rose[400],
            '--jalen-status-danger-soft' => 'color-mix(in oklab, '.Color::Rose[500].' 18%, transparent)',
            '--jalen-status-info' => Color::Sky[400],
            '--jalen-status-info-soft' => 'color-mix(in oklab, '.Color::Sky[500].' 18%, transparent)',
        ];
    }

    public static function cssCustomProperties(?string $rmbCode = null): string
    {
        $code = RmbColors::normalize($rmbCode ?? RmbColors::CNY_20);
        $lines = [':root {'];

        foreach (self::jalenBridgeTokens($code) as $name => $value) {
            $lines[] = "    {$name}: {$value};";
        }

        $lines[] = '}';
        $lines[] = '.dark {';

        foreach (self::jalenDarkBridgeTokens($code) as $name => $value) {
            $lines[] = "    {$name}: {$value};";
        }

        $lines[] = '}';

        return implode("\n", $lines);
    }
}
