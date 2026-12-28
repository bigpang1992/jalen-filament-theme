<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminUsers\Pages;

use Filament\Resources\Pages\CreateRecord;
use Jalen\FilamentTheme\Foundation\Concerns\HasFullWidthForm;
use Jalen\FilamentTheme\Foundation\Concerns\HasJalenCreateFormActions;
use Jalen\FilamentTheme\Foundation\Resources\AdminUsers\AdminUserResource;

class CreateAdminUser extends CreateRecord
{
    use HasFullWidthForm;
    use HasJalenCreateFormActions;

    protected static string $resource = AdminUserResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        AdminUserResource::assertRolesAssignable($data);

        return $data;
    }

    protected function afterCreate(): void
    {
        AdminUserResource::guardSuperAdminRole($this->record);
    }
}
