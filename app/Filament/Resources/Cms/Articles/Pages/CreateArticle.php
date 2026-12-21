<?php

namespace App\Filament\Resources\Cms\Articles\Pages;

use App\Filament\Concerns\SyncsFrontI18n;
use App\Filament\Resources\Cms\Articles\ArticleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateArticle extends CreateRecord
{
    use SyncsFrontI18n;

    protected static string $resource = ArticleResource::class;

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>|string
     */
    protected function frontI18nSpec(): array|string
    {
        return ArticleResource::frontI18nSpec();
    }
}
