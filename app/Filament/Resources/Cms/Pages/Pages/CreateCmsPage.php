<?php

namespace App\Filament\Resources\Cms\Pages\Pages;

use App\Filament\Concerns\SyncsFrontI18n;
use App\Filament\Resources\Cms\Pages\CmsPageResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCmsPage extends CreateRecord
{
    use SyncsFrontI18n;

    protected static string $resource = CmsPageResource::class;

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>|string
     */
    protected function frontI18nSpec(): array|string
    {
        return CmsPageResource::frontI18nSpec();
    }
}
