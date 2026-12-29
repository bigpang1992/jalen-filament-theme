<?php

declare(strict_types=1);

namespace App\Filament\Resources\AiCs\Faqs\Pages;

use App\Filament\Concerns\SyncsFrontI18n;
use App\Filament\Resources\AiCs\Faqs\AiCsFaqResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAiCsFaq extends CreateRecord
{
    use SyncsFrontI18n;

    protected static string $resource = AiCsFaqResource::class;

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int}>
     */
    protected function frontI18nSpec(): array
    {
        return AiCsFaqResource::frontI18nSpec();
    }
}
