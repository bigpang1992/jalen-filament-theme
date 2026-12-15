<?php

namespace Jalen\FilamentTheme;

use Filament\Support\Colors\Color;

/**
 * Dcat Admin 2.x 色板全量移植（对照 src/Color.php + theme/_colors.scss）。
 *
 * 默认主题 indigo；另支持 blue / blue-light / green（admin.layout.color）。
 *
 * @see https://learnku.com/docs/dcat-admin/2.x/theme-and-color/8085
 */
final class DcatColors
{
    public const DEFAULT_THEME = 'indigo';

    /**
     * 内置主题：primary / primary-darker / link。
     *
     * @var array<string, array{primary: string, primary-darker: string, link: string}>
     */
    public const THEMES = [
        'indigo' => [
            'primary' => '#5c6bc6',
            'primary-darker' => '#495abf',
            'link' => '#495abf',
        ],
        'blue' => [
            'primary' => '#5686d4',
            'primary-darker' => '#4277cf',
            'link' => '#4277cf',
        ],
        'blue-light' => [
            'primary' => '#4199de',
            'primary-darker' => '#278bd9',
            'link' => '#278bd9',
        ],
        'green' => [
            'primary' => '#4e9876',
            'primary-darker' => '#458769',
            'link' => '#458769',
        ],
    ];

    /**
     * Color.php::$default 全量色名（别名在 resolve 时展开）。
     *
     * @var array<string, string>
     */
    public const PALETTE = [
        'indigo' => '#5c6bc6',
        'indigo-darker' => '#495abf',
        'blue' => '#3085d6',
        'blue-darker' => '#236bb0',
        'blue1' => '#007ee5',
        'blue2' => '#3d97dd',
        'red' => '#ea5455',
        'red-darker' => '#bd4147',
        'orange' => '#dda451',
        'orange1' => '#ffcc80',
        'orange2' => '#F99037',
        'yellow' => '#edc30e',
        'green' => '#21b978',
        'cyan' => '#7367f0',
        'cyan-darker' => '#6355ee',
        'purple' => '#5b69bc',
        'custom' => '#59a9f8',
        'pink' => '#ff8acc',
        'tear' => '#01847f',
        'tear1' => '#00b5b5',
        'dark' => '#22292f',
        'white' => '#ffffff',
        'white50' => 'hsla(0,0%,100%,.5)',
        'gray' => '#b9c3cd',
        'light' => '#f7f7f9',
        'dark20' => '#f6fbff',
        'dark30' => '#f4f7fa',
        'dark35' => '#e7eef7',
        'dark40' => '#ebf0f3',
        'dark50' => '#d3dde5',
        'dark60' => '#bacad6',
        'dark70' => '#b3b9bf',
        'dark80' => '#7c858e',
        'dark85' => '#5c7089',
        'dark90' => '#252d37',
        'font' => '#414750',
        'gray-bg' => '#f1f1f1',
        'border' => '#ebeff2',
        'input-border' => '#d9d9d9',
        'background' => '#eff3f8',
        // SCSS 面层（theme/_colors.scss）
        'body-bg' => '#eff1f7',
        'body-dark-bg' => '#2c2c43',
        'body-dark-color' => '#222233',
        'body-content-dark-bg' => '#2c2c43',
        'body-darker-color' => '#1e1e2d',
        'body-dark-font' => '#a8a9bb',
        'body-dark-heading' => '#c5c6d6',
        'body-dark-border' => '#2f3144',
        'shadow' => '0 2px 4px 0 rgba(0,0,0,.05)',
    ];

    public static function normalizeTheme(?string $theme): string
    {
        $theme = strtolower(trim((string) $theme));

        if ($theme === '' || $theme === 'default') {
            return self::DEFAULT_THEME;
        }

        return array_key_exists($theme, self::THEMES) ? $theme : self::DEFAULT_THEME;
    }

    /**
     * @return array{primary: string, primary-darker: string, link: string}
     */
    public static function theme(string $theme = self::DEFAULT_THEME): array
    {
        $theme = self::normalizeTheme($theme);

        return self::THEMES[$theme];
    }

    public static function get(string $name, string $theme = self::DEFAULT_THEME): string
    {
        $themeColors = self::theme($theme);

        if (isset($themeColors[$name])) {
            return $themeColors[$name];
        }

        $aliases = [
            'info' => 'blue',
            'success' => 'green',
            'danger' => 'red',
            'warning' => 'orange',
        ];

        if (isset($aliases[$name])) {
            return self::PALETTE[$aliases[$name]];
        }

        return self::PALETTE[$name] ?? $name;
    }

    /**
     * @return array<string, string>
     */
    public static function all(string $theme = self::DEFAULT_THEME): array
    {
        $out = self::PALETTE;
        $themeColors = self::theme($theme);

        foreach ($themeColors as $key => $hex) {
            $out[$key] = $hex;
        }

        $out['info'] = $out['blue'];
        $out['success'] = $out['green'];
        $out['danger'] = $out['red'];
        $out['warning'] = $out['orange'];

        return $out;
    }

    /**
     * Filament Panel::colors() 用色阶。
     *
     * @return array{primary: array<int, string>, gray: array<int, string>, success: string, warning: string, danger: string, info: string}
     */
    public static function filamentColors(string $theme = self::DEFAULT_THEME): array
    {
        $primary = self::theme($theme)['primary'];

        return [
            'primary' => Color::hex($primary),
            'gray' => Color::Slate,
            'success' => self::PALETTE['green'],
            'warning' => self::PALETTE['orange'],
            'danger' => self::PALETTE['red'],
            'info' => self::PALETTE['blue'],
        ];
    }

    /**
     * 供 jalen-style.css 消费的桥接 token（保留 --jalen-teal-* 名以免大面积改选择器）。
     *
     * @return array<string, string>
     */
    public static function jalenBridgeTokens(string $theme = self::DEFAULT_THEME): array
    {
        $t = self::theme($theme);
        $primary = $t['primary'];
        $darker = $t['primary-darker'];
        $rgb = self::hexToRgbList($primary);

        // 由 primary 推一档浅色（hover / 深色模式亮色）
        $light = self::lighten($primary, 28);
        $mid = self::lighten($primary, 12);

        return [
            '--jalen-ink' => self::PALETTE['dark90'],
            '--jalen-ink-soft' => self::PALETTE['dark85'],
            '--jalen-chalk' => self::PALETTE['body-bg'],
            '--jalen-paper' => self::PALETTE['white'],
            '--jalen-graphite' => self::PALETTE['font'],
            '--jalen-muted' => self::PALETTE['dark80'],
            '--jalen-line' => self::PALETTE['border'],
            '--jalen-teal-300' => $light,
            '--jalen-teal-400' => $mid,
            '--jalen-teal-500' => $primary,
            '--jalen-teal-600' => $darker,
            '--jalen-teal-700' => self::darken($darker, 8),
            '--jalen-teal-rgb' => $rgb,
            '--jalen-on-teal' => self::PALETTE['white'],
            '--jalen-alert' => self::PALETTE['orange'],
            '--jalen-radius-card' => '0.25rem',
            '--jalen-radius-ctl' => '0.25rem',
            '--jalen-shadow' => self::PALETTE['shadow'],
            '--jalen-status-ok' => self::PALETTE['green'],
            '--jalen-status-ok-soft' => self::alpha(self::PALETTE['green'], 0.14),
            '--jalen-status-warn' => self::PALETTE['orange'],
            '--jalen-status-warn-soft' => self::alpha(self::PALETTE['orange'], 0.14),
            '--jalen-status-danger' => self::PALETTE['red'],
            '--jalen-status-danger-soft' => self::alpha(self::PALETTE['red'], 0.14),
            '--jalen-status-info' => self::PALETTE['blue'],
            '--jalen-status-info-soft' => self::alpha(self::PALETTE['blue'], 0.14),
            '--jalen-dark-bg' => self::PALETTE['body-dark-bg'],
            '--jalen-dark-sidebar' => self::PALETTE['body-dark-color'],
            '--jalen-dark-card' => self::PALETTE['body-dark-color'],
            '--jalen-dark-elevated' => self::PALETTE['body-darker-color'],
            '--jalen-dark-input' => self::PALETTE['body-darker-color'],
            '--jalen-dark-text' => self::PALETTE['body-dark-font'],
            '--jalen-dark-muted' => '#8b8c9e',
            '--jalen-dark-faint' => '#6f7084',
            '--jalen-dark-line' => self::PALETTE['body-dark-border'],
            '--jalen-dark-teal' => $mid,
            '--jalen-dark-teal-soft' => $primary,
            '--jalen-dark-teal-glow' => self::alpha($primary, 0.22),
            '--jalen-dark-teal-rgb' => $rgb,
            // 直出 Dcat 命名，便于组件/图表引用
            '--dcat-primary' => $primary,
            '--dcat-primary-darker' => $darker,
            '--dcat-link' => $t['link'],
            '--dcat-success' => self::PALETTE['green'],
            '--dcat-warning' => self::PALETTE['orange'],
            '--dcat-danger' => self::PALETTE['red'],
            '--dcat-info' => self::PALETTE['blue'],
            '--dcat-font' => self::PALETTE['font'],
            '--dcat-border' => self::PALETTE['border'],
            '--dcat-background' => self::PALETTE['body-bg'],
        ];
    }

    /**
     * 深色模式下覆盖的桥接 token。
     *
     * @return array<string, string>
     */
    public static function jalenDarkBridgeTokens(string $theme = self::DEFAULT_THEME): array
    {
        $t = self::theme($theme);
        $primary = $t['primary'];
        $darker = $t['primary-darker'];
        $light = self::lighten($primary, 22);
        $mid = self::lighten($primary, 10);
        $rgb = self::hexToRgbList($primary);

        return [
            '--jalen-teal-300' => $light,
            '--jalen-teal-400' => $mid,
            '--jalen-teal-500' => $primary,
            '--jalen-teal-600' => $darker,
            '--jalen-teal-700' => self::darken($darker, 6),
            '--jalen-teal-rgb' => $rgb,
            '--jalen-on-teal' => '#e8eaf6',
            '--jalen-status-ok' => self::lighten(self::PALETTE['green'], 8),
            '--jalen-status-ok-soft' => self::alpha(self::PALETTE['green'], 0.18),
            '--jalen-status-warn' => self::lighten(self::PALETTE['orange'], 6),
            '--jalen-status-warn-soft' => self::alpha(self::PALETTE['orange'], 0.18),
            '--jalen-status-danger' => self::lighten(self::PALETTE['red'], 6),
            '--jalen-status-danger-soft' => self::alpha(self::PALETTE['red'], 0.18),
            '--jalen-status-info' => self::lighten(self::PALETTE['blue'], 8),
            '--jalen-status-info-soft' => self::alpha(self::PALETTE['blue'], 0.18),
        ];
    }

    public static function cssCustomProperties(string $theme = self::DEFAULT_THEME): string
    {
        $lines = [':root {'];

        foreach (self::jalenBridgeTokens($theme) as $name => $value) {
            $lines[] = "    {$name}: {$value};";
        }

        foreach (self::all($theme) as $name => $value) {
            $safe = preg_replace('/[^a-z0-9\-]/i', '-', $name) ?? $name;
            $lines[] = "    --dcat-{$safe}: {$value};";
        }

        $lines[] = '}';
        $lines[] = '.dark {';

        foreach (self::jalenDarkBridgeTokens($theme) as $name => $value) {
            $lines[] = "    {$name}: {$value};";
        }

        $lines[] = '}';

        return implode("\n", $lines);
    }

    public static function hexToRgbList(string $hex): string
    {
        [$r, $g, $b] = self::hexToRgb($hex);

        return "{$r}, {$g}, {$b}";
    }

    public static function alpha(string $hex, float $alpha): string
    {
        [$r, $g, $b] = self::hexToRgb($hex);
        $a = max(0, min(1, $alpha));

        return "rgba({$r}, {$g}, {$b}, {$a})";
    }

    /** 近似 Color.php lighten（按通道加减）。 */
    public static function lighten(string $hex, int $amt): string
    {
        [$r, $g, $b] = self::hexToRgb($hex);

        return self::rgbToHex(
            min(255, $r + $amt),
            min(255, $g + $amt),
            min(255, $b + $amt),
        );
    }

    public static function darken(string $hex, int $amt): string
    {
        [$r, $g, $b] = self::hexToRgb($hex);

        return self::rgbToHex(
            max(0, $r - $amt),
            max(0, $g - $amt),
            max(0, $b - $amt),
        );
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    private static function rgbToHex(int $r, int $g, int $b): string
    {
        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }
}
