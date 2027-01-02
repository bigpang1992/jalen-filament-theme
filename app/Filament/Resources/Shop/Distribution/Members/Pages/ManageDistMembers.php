<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\Members\Pages;

use App\Filament\Resources\Shop\Distribution\Members\DistMemberResource;
use Filament\Resources\Pages\ManageRecords;

final class ManageDistMembers extends ManageRecords
{
    protected static string $resource = DistMemberResource::class;
}
