<?php

namespace Jalen\FilamentTheme;

use Filament\Tables\Columns\TextColumn;

/**
 * Jalen Style 一键复制列（JL-TABLE-COPYABLE）：对齐 Dcat `->copyable()`。
 *
 * @see ComponentCatalog::TABLE_COPYABLE
 */
final class TableCopyable
{
    public const CSS_CLASS = 'jalen-col-copyable';

    public static function make(string $name, ?string $label = null): TextColumn
    {
        $column = TextColumn::make($name)
            ->copyable()
            ->copyMessage('已复制')
            ->copyMessageDuration(1500)
            ->placeholder('—')
            ->extraAttributes([
                'class' => self::CSS_CLASS,
            ]);

        if ($label !== null) {
            $column->label($label);
        }

        return $column;
    }
}
