<?php

namespace Jalen\FilamentTheme;

use Closure;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * Jalen Style 快捷编辑（JL-TABLE-QUICK-EDIT）：对齐 Dcat quickEdit（弹窗轻量改字段）。
 * 与整页 Edit 并存：行操作放「快捷编辑」，完整表单仍走编辑页。
 *
 * @see ComponentCatalog::TABLE_QUICK_EDIT
 */
final class QuickEdit
{
    public const CSS_CLASS = 'jalen-quick-edit';

    /**
     * @param  array<int, mixed>  $schema
     * @param  Closure(Model, array<string, mixed>): void|null  $using
     * @param  list<string>|null  $fill  填入表单的属性；null 则 attributesToArray
     */
    public static function make(
        string $label,
        array $schema,
        ?Closure $using = null,
        ?array $fill = null,
        string $name = 'jalenQuickEdit',
    ): Action {
        return Buttons::outline(
            Action::make($name)
                ->label($label)
                ->icon(Heroicon::OutlinedPencilSquare)
                ->modalHeading($label)
            ->modalSubmitActionLabel('保存')
            ->modalWidth('lg')
            ->schema($schema)
            ->fillForm(function (Model $record) use ($fill): array {
                if ($fill !== null) {
                    $data = [];
                    foreach ($fill as $key) {
                        $data[$key] = data_get($record, $key);
                    }

                    return $data;
                }

                return $record->attributesToArray();
            })
            ->extraAttributes([
                'class' => 'jalen-toolbar-btn '.self::CSS_CLASS,
            ], merge: true)
            ->action(function (Model $record, array $data) use ($using): void {
                if ($using instanceof Closure) {
                    $using($record, $data);

                    return;
                }

                $record->fill($data);
                $record->save();
            })
        );
    }
}
