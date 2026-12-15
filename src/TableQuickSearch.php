<?php

namespace Jalen\FilamentTheme;

use Filament\Tables\Table;

/**
 * Jalen Style 表格顶栏快捷搜索（JL-TABLE-QUICK-SEARCH）：对齐 Dcat quickSearch 皮。
 *
 * @see ComponentCatalog::TABLE_QUICK_SEARCH
 */
final class TableQuickSearch
{
    public const CSS_CLASS = 'jalen-quick-search';

    public static function apply(Table $table, string $placeholder = '搜索…'): Table
    {
        return $table
            ->searchPlaceholder($placeholder)
            ->persistSearchInSession()
            ->extraAttributes([
                'class' => self::CSS_CLASS,
            ], merge: true);
    }
}
