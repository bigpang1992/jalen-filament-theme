<?php

namespace App\Filament\Resources\Landing\Pages\Pages;

use App\Filament\Concerns\SyncsFrontI18n;
use App\Filament\Resources\Landing\Pages\LandingPageResource;
use App\Models\Landing\LandingPage;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLandingPage extends EditRecord
{
    use SyncsFrontI18n;

    protected static string $resource = LandingPageResource::class;

    protected function getActions(): array
    {
        return [DeleteAction::make()];
    }

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>|string
     */
    protected function frontI18nSpec(): array|string
    {
        return LandingPageResource::frontI18nSpec();
    }

    protected function afterSave(): void
    {
        /** @var LandingPage $record */
        $record = $this->record;
        LandingPageResource::syncHomeFlag($record);
    }
}
