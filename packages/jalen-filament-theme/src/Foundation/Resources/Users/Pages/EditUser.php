<?php

namespace Jalen\FilamentTheme\Foundation\Resources\Users\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Jalen\FilamentTheme\Foundation\Concerns\HasFullWidthForm;
use Jalen\FilamentTheme\Foundation\Resources\Users\UserResource;

class EditUser extends EditRecord
{
    use HasFullWidthForm;

    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->authorize(fn ($record): bool => static::getResource()::canDelete($record)),
        ];
    }
}
