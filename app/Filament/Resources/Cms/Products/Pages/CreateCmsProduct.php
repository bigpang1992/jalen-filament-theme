<?php

namespace App\Filament\Resources\Cms\Products\Pages;

use App\Filament\Resources\Cms\Products\CmsProductResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCmsProduct extends CreateRecord
{
    protected static string $resource = CmsProductResource::class;
}
