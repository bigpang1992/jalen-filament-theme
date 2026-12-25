<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminUsers\Pages;

use Jalen\FilamentTheme\Foundation\Concerns\HasFullWidthForm;
use Jalen\FilamentTheme\Foundation\Concerns\HasJalenCreateFormActions;
use Jalen\FilamentTheme\Foundation\Resources\AdminUsers\AdminUserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAdminUser extends CreateRecord
{
    use HasFullWidthForm;
    use HasJalenCreateFormActions;

    protected static string $resource = AdminUserResource::class;

    protected function afterCreate(): void
    {
        AdminUserResource::guardSuperAdminRole($this->record);
    }
}
