<?php

namespace Jalen\FilamentTheme;

use Jalen\FilamentTheme\Forms\Components\IconPicker as IconPickerField;

/**
 * Jalen Style 图标选择器（JL-FIELD-ICON）：对齐 Dcat `$form->icon()`。
 *
 * @see https://learnku.com/docs/dcat-admin/2.x/form-fields/8096
 * @see ComponentCatalog::FIELD_ICON
 */
final class IconPicker
{
    public const CSS_CLASS = 'jalen-icon-picker';

    public static function make(string $name, ?string $label = null): IconPickerField
    {
        $field = IconPickerField::make($name)
            ->extraAttributes([
                'class' => self::CSS_CLASS,
            ]);

        if ($label !== null) {
            $field->label($label);
        }

        return $field;
    }
}
