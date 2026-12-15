<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminUsers\Pages;

use Jalen\FilamentTheme\Foundation\Resources\AdminUsers\AdminUserResource;
use Filament\Resources\Pages\ListRecords;

class ListAdminUsers extends ListRecords
{
    protected static string $resource = AdminUserResource::class;
}
