<?php

namespace Jalen\FilamentTheme;

use Filament\Tables\Table;

/**
 * Jalen Style 固定列（JL-TABLE-FIX-COLUMNS）：对齐 Dcat fixColumns。
 *
 * 通过 CSS sticky 固定左侧前 N 列、右侧后 M 列（需配合表格横向滚动）。
 *
 * @see https://learnku.com/docs/dcat-admin/2.x/use-and-extension-of-columns/8090
 * @see ComponentCatalog::TABLE_FIX_COLUMNS
 */
final class TableFixColumns
{
    public const CSS_CLASS = 'jalen-table-fix-columns';

    /**
     * @param  int  $left  从左固定列数（含复选框列时自行计入）
     * @param  int  $right 从右固定列数（通常为操作列）
     */
    public static function apply(Table $table, int $left = 2, int $right = 1): Table
    {
        $left = max(0, $left);
        $right = max(0, $right);

        return $table->extraAttributes([
            'class' => self::CSS_CLASS,
            'data-jalen-fix-left' => (string) $left,
            'data-jalen-fix-right' => (string) $right,
            'style' => '--jalen-fix-left: '.$left.'; --jalen-fix-right: '.$right.';',
        ], merge: true);
    }
}
