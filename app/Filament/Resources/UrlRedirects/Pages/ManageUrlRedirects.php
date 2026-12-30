<?php

namespace App\Filament\Resources\UrlRedirects\Pages;

use App\Filament\Resources\UrlRedirects\UrlRedirectResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageUrlRedirects extends ManageRecords
{
    protected static string $resource = UrlRedirectResource::class;

    protected function getActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
