<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminUsers\Pages;

use Jalen\FilamentTheme\Foundation\Concerns\HasFullWidthForm;
use Jalen\FilamentTheme\Foundation\Concerns\HasJalenEditFormActions;
use Jalen\FilamentTheme\Foundation\Resources\AdminUsers\AdminUserResource;
use Filament\Resources\Pages\EditRecord;

class EditAdminUser extends EditRecord
{
    use HasFullWidthForm;
    use HasJalenEditFormActions;

    protected static string $resource = AdminUserResource::class;

    protected function afterSave(): void
    {
        AdminUserResource::guardSuperAdminRole($this->record);
    }
}
