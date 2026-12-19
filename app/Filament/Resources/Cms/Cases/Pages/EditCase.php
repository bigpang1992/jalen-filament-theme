<?php

namespace App\Filament\Resources\Cms\Cases\Pages;

use App\Filament\Resources\Cms\Cases\CaseResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCase extends EditRecord
{
    protected static string $resource = CaseResource::class;

    protected function getActions(): array
    {
        return [DeleteAction::make()];
    }
}
