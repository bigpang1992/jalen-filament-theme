<?php

namespace Jalen\FilamentTheme;

use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Jalen Style 列筛选（JL-TABLE-COLUMN-FILTER）：对齐 Dcat 列头 equal / like / between。
 * Filament 无原生列头下拉，以筛选条形态呈现，类名便于 CSS 对齐。
 *
 * @see ComponentCatalog::TABLE_COLUMN_FILTER
 */
final class TableColumnFilter
{
    public const CSS_CLASS = 'jalen-column-filter';

    /**
     * @param  array<int|string, string>|Closure  $options
     */
    public static function equal(
        string $name,
        string $label,
        array|Closure $options,
        ?string $column = null,
    ): SelectFilter {
        return SelectFilter::make($name)
            ->label($label)
            ->options($options)
            ->attribute($column ?? $name);
    }

    public static function like(string $name, string $label, ?string $column = null): Filter
    {
        $attribute = $column ?? $name;

        return Filter::make($name)
            ->label($label)
            ->schema([
                TextInput::make('value')
                    ->label($label)
                    ->placeholder('包含…'),
            ])
            ->query(function (Builder $query, array $data) use ($attribute): Builder {
                $value = trim((string) ($data['value'] ?? ''));
                if ($value === '') {
                    return $query;
                }

                return $query->where($attribute, 'like', '%'.$value.'%');
            })
            ->indicateUsing(function (array $data) use ($label): array {
                $value = trim((string) ($data['value'] ?? ''));

                return $value !== '' ? ["{$label}：{$value}"] : [];
            });
    }

    public static function between(string $name, string $label, ?string $column = null): Filter
    {
        $attribute = $column ?? $name;

        return Filter::make($name)
            ->label($label)
            ->schema([
                TextInput::make('min')
                    ->label('最小')
                    ->numeric(),
                TextInput::make('max')
                    ->label('最大')
                    ->numeric(),
            ])
            ->columns(2)
            ->query(function (Builder $query, array $data) use ($attribute): Builder {
                $min = $data['min'] ?? null;
                $max = $data['max'] ?? null;

                if ($min !== null && $min !== '') {
                    $query->where($attribute, '>=', $min);
                }
                if ($max !== null && $max !== '') {
                    $query->where($attribute, '<=', $max);
                }

                return $query;
            })
            ->indicateUsing(function (array $data) use ($label): array {
                $min = $data['min'] ?? null;
                $max = $data['max'] ?? null;
                if (($min === null || $min === '') && ($max === null || $max === '')) {
                    return [];
                }

                return ["{$label}：".($min !== null && $min !== '' ? $min : '…').' ~ '.($max !== null && $max !== '' ? $max : '…')];
            });
    }

    public static function applyLayout(Table $table): Table
    {
        return $table->extraAttributes([
            'class' => self::CSS_CLASS.'-wrap',
        ], merge: true);
    }
}
