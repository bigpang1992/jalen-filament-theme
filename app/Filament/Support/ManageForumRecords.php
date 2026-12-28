<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

abstract class ManageForumRecords extends ManageRecords
{
    protected function getHeaderActions(): array
    {
        $resource = static::getResource();
        $create = CreateAction::make();
        if (method_exists($resource, 'frontI18nSpec')) {
            $create->mutateDataUsing(fn (array $data): array => FrontI18nForm::packSave($data, $resource::frontI18nSpec()));
        }

        return [$create];
    }
}
