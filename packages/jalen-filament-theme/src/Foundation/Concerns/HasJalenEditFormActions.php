<?php

namespace Jalen\FilamentTheme\Foundation\Concerns;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Support\Icons\Heroicon;
use Jalen\FilamentTheme\FormActions;

/**
 * 编辑页底栏对齐菜单编辑：删除 / 取消 / 保存，页头不再放删除。
 */
trait HasJalenEditFormActions
{
    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        return FormActions::edit(
            DeleteAction::make()
                ->label(__('filament-actions::delete.single.label'))
                ->icon(Heroicon::OutlinedTrash)
                ->authorize(fn (): bool => static::getResource()::canDelete($this->getRecord())),
            $this->getCancelFormAction()
                ->label(__('filament-panels::resources/pages/edit-record.form.actions.cancel.label'))
                ->icon(Heroicon::OutlinedXMark),
            $this->getSaveFormAction()
                ->label(__('filament-panels::resources/pages/edit-record.form.actions.save.label'))
                ->icon(Heroicon::OutlinedCheck),
        );
    }
}
