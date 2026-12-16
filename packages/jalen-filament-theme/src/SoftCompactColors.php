<?php

namespace Jalen\FilamentTheme;

use Filament\Support\Colors\Color;

/**
 * Soft+Compact 自有色板：按官方 Soft demo 观感仿制的暖灰 + 柔和森绿，非付费包源码。
 *
 * @see https://demo.filamentphp.com/?theme=soft
 */
final class SoftCompactColors
{
    /**
     * Soft demo 暖灰（hue ≈ 70–82），比冷 slate 更柔和。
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
     * Soft demo 主色：低饱和森绿。
     *
     * @var array<int, string>
     */
    public const Primary = [
        50 => 'oklch(0.979 0.012 164.800)',
        100 => 'oklch(0.935 0.024 163.100)',
        200 => 'oklch(0.867 0.042 163.100)',
        300 => 'oklch(0.776 0.060 163.000)',
        400 => 'oklch(0.660 0.072 163.300)',
        500 => 'oklch(0.542 0.076 162.200)',
        600 => 'oklch(0.500 0.071 162.267)',
        700 => 'oklch(0.439 0.060 164.985)',
        800 => 'oklch(0.379 0.053 165.200)',
        900 => 'oklch(0.329 0.045 165.500)',
        950 => 'oklch(0.262 0.032 166.900)',
    ];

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
    public static function filamentColors(): array
    {
        return [
            'primary' => self::Primary,
            'gray' => self::Gray,
            'success' => Color::Emerald,
            'warning' => Color::Amber,
            'danger' => Color::Rose,
            'info' => Color::Sky,
        ];
    }
}
