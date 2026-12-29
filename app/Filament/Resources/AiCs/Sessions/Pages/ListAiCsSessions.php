<?php

declare(strict_types=1);

namespace App\Filament\Resources\AiCs\Sessions\Pages;

use App\Filament\Resources\AiCs\Sessions\AiCsSessionResource;
use Filament\Resources\Pages\ListRecords;

class ListAiCsSessions extends ListRecords
{
    protected static string $resource = AiCsSessionResource::class;
}
