<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminUsers\Pages;

use Filament\Resources\Pages\EditRecord;
use Jalen\FilamentTheme\Foundation\Concerns\HasFullWidthForm;
use Jalen\FilamentTheme\Foundation\Concerns\HasJalenEditFormActions;
use Jalen\FilamentTheme\Foundation\Resources\AdminUsers\AdminUserResource;

class EditAdminUser extends EditRecord
{
    use HasFullWidthForm;
    use HasJalenEditFormActions;

    protected static string $resource = AdminUserResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        AdminUserResource::assertRolesAssignable($data);

        return $data;
    }

    protected function afterSave(): void
    {
        AdminUserResource::guardSuperAdminRole($this->record);
    }
}
