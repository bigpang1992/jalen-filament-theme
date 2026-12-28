<?php

declare(strict_types=1);

namespace App\Filament\Resources\Forum\LatePayments\Pages;

use App\Filament\Resources\Forum\LatePayments\LatePaymentsResource;
use App\Filament\Support\ManageForumRecords;

class ManageLatePayments extends ManageForumRecords
{
    protected static string $resource = LatePaymentsResource::class;
}
