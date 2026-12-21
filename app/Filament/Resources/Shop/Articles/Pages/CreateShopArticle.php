<?php

namespace App\Filament\Resources\Shop\Articles\Pages;

use App\Filament\Resources\Shop\Articles\ShopArticleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateShopArticle extends CreateRecord
{
    protected static string $resource = ShopArticleResource::class;
}
