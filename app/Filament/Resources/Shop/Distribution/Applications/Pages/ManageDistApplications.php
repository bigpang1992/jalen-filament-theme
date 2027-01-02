<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\Applications\Pages;

use App\Filament\Resources\Shop\Distribution\Applications\DistApplicationResource;
use Filament\Resources\Pages\ManageRecords;

final class ManageDistApplications extends ManageRecords
{
    protected static string $resource = DistApplicationResource::class;
}
