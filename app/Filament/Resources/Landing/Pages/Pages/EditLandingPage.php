<?php

namespace App\Filament\Resources\Landing\Pages\Pages;

use App\Filament\Resources\Landing\Pages\LandingPageResource;
use App\Models\Landing\LandingPage;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLandingPage extends EditRecord
{
    protected static string $resource = LandingPageResource::class;

    protected function getActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function afterSave(): void
    {
        /** @var LandingPage $record */
        $record = $this->record;
        LandingPageResource::syncHomeFlag($record);
    }
}
