<?php

namespace Jalen\FilamentTheme;

use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Jalen Style 规格筛选器（JL-FILTER-SELECTOR）：对齐 Dcat Grid Selector（chip 多维筛选）。
 *
 * @see https://learnku.com/docs/dcat-admin/2.x/specification-filter/8100
 * @see ComponentCatalog::FILTER_SELECTOR
 */
final class SpecSelector
{
    public const CSS_CLASS = 'jalen-spec-selector';

    /**
     * 单个规格维度。multiple=true 时 OR 多选；false 时单选（CheckboxList 仍可点多项，查询取首个）。
     *
     * @param  array<int|string, string>|Closure  $options
     * @param  Closure(Builder, array<int, mixed>): void|null  $queryUsing
     */
    public static function make(
        string $name,
        string $label,
        array|Closure $options,
        bool $multiple = true,
        ?Closure $queryUsing = null,
        string $column = '',
    ): Filter {
        $column = $column !== '' ? $column : $name;

        return Filter::make($name)
            ->label($label)
            ->form([
                CheckboxList::make('values')
                    ->label($label)
                    ->options($options)
                    ->columns(6)
                    ->bulkToggleable(false)
                    ->extraAttributes([
                        'class' => self::CSS_CLASS,
                        'data-jalen-spec' => $multiple ? 'multi' : 'one',
                    ]),
            ])
            ->indicateUsing(function (array $state) use ($label, $options): array {
                $values = array_values(array_filter((array) ($state['values'] ?? []), static fn ($v): bool => $v !== null && $v !== ''));
                if ($values === []) {
                    return [];
                }

                $opts = is_array($options) ? $options : [];
                $texts = array_map(
                    static fn ($v): string => (string) ($opts[$v] ?? $opts[(string) $v] ?? $v),
                    $values,
                );

                return [$label.': '.implode(' / ', $texts)];
            })
            ->query(function (Builder $query, array $state) use ($multiple, $queryUsing, $column): void {
                $values = array_values(array_filter((array) ($state['values'] ?? []), static fn ($v): bool => $v !== null && $v !== ''));
                if ($values === []) {
                    return;
                }

                if (! $multiple) {
                    $values = [reset($values)];
                }

                if ($queryUsing instanceof Closure) {
                    $queryUsing($query, $values);

                    return;
                }

                if (count($values) === 1) {
                    $query->where($column, $values[0]);

                    return;
                }

                $query->whereIn($column, $values);
            });
    }

    /**
     * 规格筛选放在表格上方（Dcat selector 位置）。
     */
    public static function applyLayout(Table $table): Table
    {
        return $table
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(1)
            ->filtersFormWidth('full');
    }
}
