<?php

declare(strict_types=1);

namespace App\Filament\Resources\AiCs\Faqs\Pages;

use App\Filament\Concerns\SyncsFrontI18n;
use App\Filament\Resources\AiCs\Faqs\AiCsFaqResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAiCsFaq extends EditRecord
{
    use SyncsFrontI18n;

    protected static string $resource = AiCsFaqResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int}>
     */
    protected function frontI18nSpec(): array
    {
        return AiCsFaqResource::frontI18nSpec();
    }
}
