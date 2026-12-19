<?php

namespace App\Filament\Resources\Landing\Pages\Pages;

use App\Filament\Resources\Landing\Pages\LandingPageResource;
use App\Models\Landing\LandingPage;
use Filament\Resources\Pages\CreateRecord;

class CreateLandingPage extends CreateRecord
{
    protected static string $resource = LandingPageResource::class;

    protected function afterCreate(): void
    {
        /** @var LandingPage $record */
        $record = $this->record;
        LandingPageResource::syncHomeFlag($record);
    }
}
