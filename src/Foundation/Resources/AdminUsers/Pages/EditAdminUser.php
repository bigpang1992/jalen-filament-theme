<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminUsers\Pages;

use Jalen\FilamentTheme\Foundation\Concerns\HasFullWidthForm;
use Jalen\FilamentTheme\Foundation\Resources\AdminUsers\AdminUserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAdminUser extends EditRecord
{
    use HasFullWidthForm;

    protected static string $resource = AdminUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->authorize(fn ($record): bool => static::getResource()::canDelete($record)),
        ];
    }

    protected function afterSave(): void
    {
        AdminUserResource::guardSuperAdminRole($this->record);
    }
}
