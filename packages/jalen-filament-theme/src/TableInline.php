<?php

namespace Jalen\FilamentTheme;

use Closure;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;

/**
 * Jalen Style 行内编辑列（JL-TABLE-INLINE）：对齐 Dcat editable / switch / select。
 *
 * @see https://learnku.com/docs/dcat-admin/2.x/in-line-editing/8474
 * @see ComponentCatalog::TABLE_INLINE
 */
final class TableInline
{
    public const CSS_CLASS = 'jalen-table-inline';

    /**
     * Dcat switch：布尔/0-1 开关。
     *
     * @param  array<string, mixed>  $extraAttributes
     */
    public static function toggle(string $name, ?string $label = null, array $extraAttributes = []): ToggleColumn
    {
        $column = ToggleColumn::make($name)
            ->onColor('primary')
            ->offColor('gray')
            ->extraAttributes(array_merge([
                'class' => self::CSS_CLASS.' '.self::CSS_CLASS.'--toggle',
            ], $extraAttributes));

        if ($label !== null) {
            $column->label($label);
        }

        return $column;
    }

    /**
     * Dcat editable：行内文本/数字。
     *
     * @param  array<string, mixed>  $extraAttributes
     */
    public static function text(string $name, ?string $label = null, array $extraAttributes = []): TextInputColumn
    {
        $column = TextInputColumn::make($name)
            ->extraAttributes(array_merge([
                'class' => self::CSS_CLASS.' '.self::CSS_CLASS.'--text',
            ], $extraAttributes));

        if ($label !== null) {
            $column->label($label);
        }

        return $column;
    }

    /**
     * Dcat select：行内下拉。
     *
     * @param  array<int|string, string>|Closure  $options
     * @param  array<string, mixed>  $extraAttributes
     */
    public static function select(
        string $name,
        array|Closure $options,
        ?string $label = null,
        array $extraAttributes = [],
    ): SelectColumn {
        $column = SelectColumn::make($name)
            ->options($options)
            ->selectablePlaceholder(false)
            ->extraAttributes(array_merge([
                'class' => self::CSS_CLASS.' '.self::CSS_CLASS.'--select',
            ], $extraAttributes));

        if ($label !== null) {
            $column->label($label);
        }

        return $column;
    }

    /**
     * Dcat switchGroup：同行多开关（返回多列，调用方展开进 columns）。
     *
     * @param  list<array{name: string, label: string}>  $toggles
     * @return list<ToggleColumn>
     */
    public static function switchGroup(array $toggles): array
    {
        $columns = [];

        foreach ($toggles as $toggle) {
            $columns[] = self::toggle($toggle['name'], $toggle['label'], [
                'class' => self::CSS_CLASS.' '.self::CSS_CLASS.'--toggle '.self::CSS_CLASS.'--switch-group',
            ]);
        }

        return $columns;
    }
}
