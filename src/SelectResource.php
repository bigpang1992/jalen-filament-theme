<?php

namespace Jalen\FilamentTheme;

use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\ModalTableSelect;

/**
 * Jalen Style 弹窗选表（JL-FIELD-SELECT-RESOURCE）：对齐 Dcat selectResource。
 *
 * @see https://learnku.com/docs/dcat-admin/2.x/quick-creation/8102
 * @see ComponentCatalog::FIELD_SELECT_RESOURCE
 */
final class SelectResource
{
    public const CSS_CLASS = 'jalen-select-resource';

    /**
     * @param  class-string  $tableConfiguration  须实现 configure(Table $table): Table
     */
    public static function make(
        string $name,
        string $tableConfiguration,
        ?string $label = null,
        string|Closure|null $relationship = null,
        string|Closure|null $titleAttribute = null,
        bool $multiple = false,
    ): ModalTableSelect {
        $field = ModalTableSelect::make($name)
            ->tableConfiguration($tableConfiguration)
            ->extraAttributes([
                'class' => self::CSS_CLASS,
            ])
            ->selectAction(function (Action $action) use ($label): Action {
                return $action
                    ->label($label ? '选择'.$label : '从列表选择')
                    ->modalHeading($label ? '选择'.$label : '选择记录')
                    ->modalSubmitActionLabel('确认选择')
                    ->slideOver(false);
            });

        if ($label !== null) {
            $field->label($label);
        }

        if ($relationship !== null) {
            $field->relationship($relationship, $titleAttribute);
        }

        if ($multiple) {
            $field->multiple();
        }

        return $field;
    }
}
