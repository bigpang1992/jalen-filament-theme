<?php

namespace Jalen\FilamentTheme;

use Closure;
use Filament\Forms\Components\CheckboxList;

/**
 * Jalen Style 左右穿梭多选（JL-FIELD-LISTBOX）：对齐 Dcat `$form->listbox()`。
 * 底层 CheckboxList + 双栏搜索皮；options 可为闭包。
 *
 * @see ComponentCatalog::FIELD_LISTBOX
 */
final class ListboxField
{
    public const CSS_CLASS = 'jalen-listbox-field';

    /**
     * @param  array<int|string, string>|Closure  $options
     */
    public static function make(
        string $name,
        array|Closure $options,
        ?string $label = null,
    ): CheckboxList {
        $field = CheckboxList::make($name)
            ->options($options)
            ->searchable()
            ->bulkToggleable()
            ->columns(1)
            ->extraAttributes([
                'class' => self::CSS_CLASS,
            ]);

        if ($label !== null) {
            $field->label($label);
        }

        return $field;
    }
}
