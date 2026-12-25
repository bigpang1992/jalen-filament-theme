<?php

namespace Jalen\FilamentTheme\Foundation\Concerns;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Jalen\FilamentTheme\FormActions;

/**
 * 新建页底栏对齐菜单新建：取消 / 保存。
 */
trait HasJalenCreateFormActions
{
    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        $actions = FormActions::create(
            $this->getCancelFormAction()
                ->label(__('filament-panels::resources/pages/create-record.form.actions.cancel.label'))
                ->icon(Heroicon::OutlinedXMark),
            $this->getCreateFormAction()
                ->label(__('filament-panels::resources/pages/create-record.form.actions.create.label'))
                ->icon(Heroicon::OutlinedCheck),
        );

        if ($this->canCreateAnother()) {
            $actions[] = $this->getCreateAnotherFormAction();
        }

        return $actions;
    }
}
