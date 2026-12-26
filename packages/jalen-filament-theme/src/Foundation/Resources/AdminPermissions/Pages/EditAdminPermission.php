<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminPermissions\Pages;

use Filament\Resources\Pages\EditRecord;
use Jalen\FilamentTheme\Foundation\Concerns\HasFullWidthForm;
use Jalen\FilamentTheme\Foundation\Concerns\HasJalenEditFormActions;
use Jalen\FilamentTheme\Foundation\Resources\AdminPermissions\AdminPermissionResource;

class EditAdminPermission extends EditRecord
{
    use HasFullWidthForm;
    use HasJalenEditFormActions;

    protected static string $resource = AdminPermissionResource::class;
}
