<?php

namespace App\Filament\Resources\Shop\Articles\Pages;

use App\Filament\Resources\Shop\Articles\ShopArticleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShopArticles extends ListRecords
{
    protected static string $resource = ShopArticleResource::class;

    protected function getActions(): array
    {
        return [CreateAction::make()];
    }
}
