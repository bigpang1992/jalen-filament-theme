<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminPermissions\Pages;

use Filament\Resources\Pages\CreateRecord;
use Jalen\FilamentTheme\Foundation\Concerns\HasFullWidthForm;
use Jalen\FilamentTheme\Foundation\Concerns\HasJalenCreateFormActions;
use Jalen\FilamentTheme\Foundation\Resources\AdminPermissions\AdminPermissionResource;

class CreateAdminPermission extends CreateRecord
{
    use HasFullWidthForm;
    use HasJalenCreateFormActions;

    protected static string $resource = AdminPermissionResource::class;
}
