<?php

namespace App\Filament\Resources\Cms\Articles\Pages;

use App\Filament\Concerns\SyncsFrontI18n;
use App\Filament\Resources\Cms\Articles\ArticleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditArticle extends EditRecord
{
    use SyncsFrontI18n;

    protected static string $resource = ArticleResource::class;

    protected function getActions(): array
    {
        return [DeleteAction::make()];
    }

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>|string
     */
    protected function frontI18nSpec(): array|string
    {
        return ArticleResource::frontI18nSpec();
    }
}
