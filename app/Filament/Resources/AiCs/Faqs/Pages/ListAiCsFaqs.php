<?php

declare(strict_types=1);

namespace App\Filament\Resources\AiCs\Faqs\Pages;

use App\Filament\Resources\AiCs\Faqs\AiCsFaqResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAiCsFaqs extends ListRecords
{
    protected static string $resource = AiCsFaqResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
