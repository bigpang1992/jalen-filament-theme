<?php

namespace Jalen\FilamentTheme;

use Closure;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;

/**
 * Jalen Style 列展示（JL-TABLE-DISPLAY）：对齐 Dcat dot / bool / label / progressBar。
 *
 * @see https://learnku.com/docs/dcat-admin/2.x/display-and-extension-of-columns/8091
 * @see ComponentCatalog::TABLE_DISPLAY_DOT
 */
final class TableDisplay
{
    public const CSS_DOT = 'jalen-col-dot';

    public const CSS_BOOL = 'jalen-col-bool';

    public const CSS_LABEL = 'jalen-col-label';

    public const CSS_PROGRESS = 'jalen-col-progress';

    /**
     * Dcat dot：色点 + 文案。
     *
     * @param  Closure(mixed): string|array<int|string, string>  $colorMap  state => success|warning|danger|info|gray|primary
     * @param  Closure(mixed): string|array<int|string, string>|null  $labelMap
     */
    public static function dot(
        string $name,
        Closure|array $colorMap,
        Closure|array|null $labelMap = null,
        ?string $label = null,
    ): TextColumn {
        $column = TextColumn::make($name)
            ->badge()
            ->color(self::resolver($colorMap))
            ->extraAttributes(['class' => self::CSS_DOT]);

        if ($labelMap !== null) {
            $column->formatStateUsing(self::resolver($labelMap));
        }

        if ($label !== null) {
            $column->label($label);
        }

        return $column;
    }

    /**
     * Dcat bool：✓ / ✗。
     */
    public static function bool(string $name, ?string $label = null): IconColumn
    {
        $column = IconColumn::make($name)
            ->boolean()
            ->trueColor('success')
            ->falseColor('danger')
            ->extraAttributes(['class' => self::CSS_BOOL]);

        if ($label !== null) {
            $column->label($label);
        }

        return $column;
    }

    /**
     * Dcat label：彩色徽章（语义同 badge，类名对齐组件库）。
     *
     * @param  Closure(mixed): string|array<int|string, string>  $colorMap
     * @param  Closure(mixed): string|array<int|string, string>|null  $labelMap
     */
    public static function label(
        string $name,
        Closure|array $colorMap,
        Closure|array|null $labelMap = null,
        ?string $columnLabel = null,
    ): TextColumn {
        $column = TextColumn::make($name)
            ->badge()
            ->color(self::resolver($colorMap))
            ->extraAttributes(['class' => self::CSS_LABEL]);

        if ($labelMap !== null) {
            $column->formatStateUsing(self::resolver($labelMap));
        }

        if ($columnLabel !== null) {
            $column->label($columnLabel);
        }

        return $column;
    }

    /**
     * Dcat progressBar：0–100 进度条。
     *
     * @param  Closure(mixed $state, mixed $record): int|null  $percent
     */
    public static function progress(
        string $name,
        ?Closure $percent = null,
        ?string $label = null,
    ): ViewColumn {
        $column = ViewColumn::make($name)
            ->view('jalen-filament-theme::jalen.columns.progress-bar')
            ->viewData([
                'percentResolver' => $percent,
            ])
            ->extraAttributes(['class' => self::CSS_PROGRESS]);

        if ($label !== null) {
            $column->label($label);
        }

        return $column;
    }

    /**
     * @param  Closure(mixed): string|array<int|string, string>  $map
     * @return Closure(mixed): string
     */
    private static function resolver(Closure|array $map): Closure
    {
        if ($map instanceof Closure) {
            return $map;
        }

        return static function (mixed $state) use ($map): string {
            $key = is_bool($state) ? (int) $state : $state;

            return (string) ($map[$key] ?? $map[(string) $key] ?? $state);
        };
    }
}
