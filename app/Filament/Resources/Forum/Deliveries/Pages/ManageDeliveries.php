<?php

declare(strict_types=1);

namespace App\Filament\Resources\Forum\Deliveries\Pages;

use App\Filament\Resources\Forum\Deliveries\DeliveriesResource;
use App\Filament\Support\ManageForumRecords;

class ManageDeliveries extends ManageForumRecords
{
    protected static string $resource = DeliveriesResource::class;
}
