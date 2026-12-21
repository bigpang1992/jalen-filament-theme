<?php

namespace App\Filament\Resources\Cms\Products\Pages;

use App\Filament\Concerns\SyncsFrontI18n;
use App\Filament\Resources\Cms\Products\CmsProductResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCmsProduct extends CreateRecord
{
    use SyncsFrontI18n;

    protected static string $resource = CmsProductResource::class;

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>|string
     */
    protected function frontI18nSpec(): array|string
    {
        return CmsProductResource::frontI18nSpec();
    }
}
