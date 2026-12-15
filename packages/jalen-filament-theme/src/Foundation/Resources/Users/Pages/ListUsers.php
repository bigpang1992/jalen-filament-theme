<?php

namespace Jalen\FilamentTheme\Foundation\Resources\Users\Pages;

use Filament\Resources\Pages\ListRecords;
use Jalen\FilamentTheme\Foundation\Resources\Users\UserResource;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;
}
