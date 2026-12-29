<?php

namespace App\Filament\Resources\Shop\Banners\Pages;

use App\Filament\Resources\Shop\Banners\ShopBannerResource;
use App\Models\Shop\ShopBanner;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShopBanner extends EditRecord
{
    protected static string $resource = ShopBannerResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $image = trim((string) ($data['image'] ?? ''));
        $data['current_image'] = $image;
        if ($image !== '' && (str_starts_with($image, '/') || str_starts_with($image, 'http://') || str_starts_with($image, 'https://'))) {
            $data['image'] = null;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();
        if (blank($data['image'] ?? null) && $record instanceof ShopBanner && filled($record->image)) {
            $data['image'] = $record->image;
        }

        return $data;
    }
}
