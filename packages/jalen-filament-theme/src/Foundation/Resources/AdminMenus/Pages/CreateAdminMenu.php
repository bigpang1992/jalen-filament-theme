<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminMenus\Pages;

use Jalen\FilamentTheme\Foundation\Concerns\HasFullWidthForm;
use Jalen\FilamentTheme\Foundation\Resources\AdminMenus\AdminMenuResource;
use Jalen\FilamentTheme\FormActions;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;

class CreateAdminMenu extends CreateRecord
{
    use HasFullWidthForm;

    protected static string $resource = AdminMenuResource::class;

    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        return FormActions::create(
            $this->getCancelFormAction()
                ->label('取消')
                ->icon(Heroicon::OutlinedXMark),
            $this->getCreateFormAction()
                ->label('保存')
                ->icon(Heroicon::OutlinedCheck),
        );
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['extension'] = $data['extension'] ?? '';
        $data['parent_id'] = (int) ($data['parent_id'] ?? 0);
        $data['title_i18n'] = AdminMenu::normalizeTitleI18n($data['title_i18n'] ?? null);

        return $data;
    }
}
