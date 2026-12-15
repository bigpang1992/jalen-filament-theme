<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminPermissions\Pages;

use Jalen\FilamentTheme\Foundation\Concerns\HasFullWidthForm;
use Jalen\FilamentTheme\Foundation\Resources\AdminPermissions\AdminPermissionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAdminPermission extends CreateRecord
{
    use HasFullWidthForm;

    protected static string $resource = AdminPermissionResource::class;
}
