<?php

namespace App\Filament\Resources\Landing\Pages\Pages;

use App\Filament\Concerns\SyncsFrontI18n;
use App\Filament\Resources\Landing\Pages\LandingPageResource;
use App\Models\Landing\LandingPage;
use Filament\Resources\Pages\CreateRecord;

class CreateLandingPage extends CreateRecord
{
    use SyncsFrontI18n;

    protected static string $resource = LandingPageResource::class;

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>|string
     */
    protected function frontI18nSpec(): array|string
    {
        return LandingPageResource::frontI18nSpec();
    }

    protected function afterCreate(): void
    {
        /** @var LandingPage $record */
        $record = $this->record;
        LandingPageResource::syncHomeFlag($record);
    }
}
