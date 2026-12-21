<?php

namespace App\Filament\Resources\Cms\Products\Pages;

use App\Filament\Concerns\SyncsFrontI18n;
use App\Filament\Resources\Cms\Products\CmsProductResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCmsProduct extends EditRecord
{
    use SyncsFrontI18n;

    protected static string $resource = CmsProductResource::class;

    protected function getActions(): array
    {
        return [DeleteAction::make()];
    }

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>|string
     */
    protected function frontI18nSpec(): array|string
    {
        return CmsProductResource::frontI18nSpec();
    }
}
