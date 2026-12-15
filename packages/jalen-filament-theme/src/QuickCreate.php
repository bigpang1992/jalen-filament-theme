<?php

namespace Jalen\FilamentTheme;

use Closure;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * Jalen Style 快捷创建（JL-TABLE-QUICK-CREATE）：对齐 Dcat quickCreate（弹窗轻量表单）。
 *
 * 与整页 Create 并存：工具栏可同时放「快捷创建」与完整「新增」。
 *
 * @see https://learnku.com/docs/dcat-admin/2.x/quick-creation/8102
 * @see ComponentCatalog::TABLE_QUICK_CREATE
 */
final class QuickCreate
{
    public const CSS_CLASS = 'jalen-quick-create';

    /**
     * @param  array<int, mixed>  $schema  Filament 表单组件
     * @param  class-string<Model>  $model
     * @param  Closure(array<string, mixed>): Model|null  $using
     */
    public static function make(
        string $label,
        array $schema,
        string $model,
        ?Closure $using = null,
        string $name = 'jalenQuickCreate',
    ): Action {
        return Action::make($name)
            ->label($label)
            ->icon(Heroicon::OutlinedBolt)
            ->color('primary')
            ->button()
            ->modalHeading($label)
            ->modalSubmitActionLabel('创建')
            ->modalWidth('lg')
            ->schema($schema)
            ->extraAttributes([
                'class' => 'jalen-toolbar-btn jalen-toolbar-btn--create '.self::CSS_CLASS,
            ])
            ->action(function (array $data) use ($model, $using): void {
                if ($using instanceof Closure) {
                    $using($data);

                    return;
                }

                /** @var Model $record */
                $record = new $model;
                $record->fill($data);
                $record->save();
            });
    }
}
