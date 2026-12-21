<?php

namespace App\Filament\Resources\Shop\Articles\Pages;

use App\Filament\Resources\Shop\Articles\ShopArticleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShopArticle extends EditRecord
{
    protected static string $resource = ShopArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
