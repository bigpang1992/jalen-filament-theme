<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminUsers\Pages;

use Filament\Resources\Pages\ListRecords;
use Jalen\FilamentTheme\Foundation\Resources\AdminUsers\AdminUserResource;

class ListAdminUsers extends ListRecords
{
    protected static string $resource = AdminUserResource::class;
}
