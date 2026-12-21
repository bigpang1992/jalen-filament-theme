<?php

namespace App\Filament\Concerns;

use App\Filament\Support\FrontI18nForm;

trait SyncsFrontI18n
{
    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>|string
     */
    abstract protected function frontI18nSpec(): array|string;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return FrontI18nForm::unpackFill($data, $this->frontI18nSpec());
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return FrontI18nForm::packSave($data, $this->frontI18nSpec());
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $existing = null;
        if (isset($this->record) && is_object($this->record) && isset($this->record->i18n)) {
            $existing = $this->record->i18n;
        }

        return FrontI18nForm::packSave($data, $this->frontI18nSpec(), $existing);
    }
}
