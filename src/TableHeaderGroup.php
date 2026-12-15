<?php

namespace Jalen\FilamentTheme;

use Closure;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\ColumnGroup;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Jalen Style 组合表头（JL-TABLE-HEADER-GROUP）：对齐 Dcat 双表头 / 组合表头。
 *
 * @see https://learnku.com/docs/dcat-admin/2.x/
 * @see ComponentCatalog::TABLE_HEADER_GROUP
 */
final class TableHeaderGroup
{
    public const CSS_CLASS = 'jalen-table-header-group';

    /**
     * @param  array<int, Column>|Closure  $columns
     */
    public static function make(string|Htmlable|Closure $label, array|Closure $columns = []): ColumnGroup
    {
        return ColumnGroup::make($label, $columns)
            ->extraHeaderAttributes([
                'class' => self::CSS_CLASS,
            ]);
    }
}
