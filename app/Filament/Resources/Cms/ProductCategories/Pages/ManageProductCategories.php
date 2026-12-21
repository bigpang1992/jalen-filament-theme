<?php

namespace App\Filament\Resources\Cms\ProductCategories\Pages;

use App\Filament\Resources\Cms\ProductCategories\ProductCategoryResource;
use App\Filament\Support\FrontI18nForm;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageProductCategories extends ManageRecords
{
    protected static string $resource = ProductCategoryResource::class;

    protected function getActions(): array
    {
        return [
            CreateAction::make()
                ->mutateFormDataUsing(fn (array $data): array => FrontI18nForm::packSave($data, ProductCategoryResource::frontI18nSpec())),
        ];
    }
}
