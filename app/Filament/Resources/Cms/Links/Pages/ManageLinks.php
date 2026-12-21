<?php

namespace App\Filament\Resources\Cms\Links\Pages;

use App\Filament\Resources\Cms\Links\LinkResource;
use App\Filament\Support\FrontI18nForm;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageLinks extends ManageRecords
{
    protected static string $resource = LinkResource::class;

    protected function getActions(): array
    {
        return [
            CreateAction::make()
                ->mutateFormDataUsing(fn (array $data): array => FrontI18nForm::packSave($data, LinkResource::frontI18nSpec())),
        ];
    }
}
