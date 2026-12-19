<?php

namespace App\Filament\Resources\Cms\Links\Pages;

use App\Filament\Resources\Cms\Links\LinkResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageLinks extends ManageRecords
{
    protected static string $resource = LinkResource::class;

    protected function getActions(): array
    {
        return [CreateAction::make()];
    }
}
