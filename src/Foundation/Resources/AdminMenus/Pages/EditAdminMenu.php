<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminMenus\Pages;

use Jalen\FilamentTheme\Foundation\Concerns\HasFullWidthForm;
use Jalen\FilamentTheme\Foundation\Resources\AdminMenus\AdminMenuResource;
use Jalen\FilamentTheme\FormActions;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

/**
 * 菜单编辑：底栏动作全部走 Jalen FormActions / Buttons 契约。
 */
class EditAdminMenu extends EditRecord
{
    use HasFullWidthForm;

    protected static string $resource = AdminMenuResource::class;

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
                ->label('删除')
                ->icon(Heroicon::OutlinedTrash)
                ->modalHeading('确认删除此菜单？')
                ->modalDescription('删除后不可恢复；若仍有子菜单请先处理子项。')
                ->modalSubmitActionLabel('确认删除')
                ->authorize(fn ($record): bool => static::getResource()::canDelete($record)),
            $this->getCancelFormAction()
                ->label('取消')
                ->icon(Heroicon::OutlinedXMark),
            $this->getSaveFormAction()
                ->label('保存')
                ->icon(Heroicon::OutlinedCheck),
        );
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['extension'] = $data['extension'] ?? '';
        $data['parent_id'] = (int) ($data['parent_id'] ?? 0);
        $data['title_i18n'] = AdminMenu::normalizeTitleI18n($data['title_i18n'] ?? null);

        return $data;
    }
}
