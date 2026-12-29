<?php

declare(strict_types=1);

namespace App\Filament\Resources\AiCs\Documents\Pages;

use App\Filament\Resources\AiCs\Documents\AiCsDocumentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAiCsDocuments extends ListRecords
{
    protected static string $resource = AiCsDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
