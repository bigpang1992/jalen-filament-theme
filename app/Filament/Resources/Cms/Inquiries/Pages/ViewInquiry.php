<?php

namespace App\Filament\Resources\Cms\Inquiries\Pages;

use App\Filament\Resources\Cms\Inquiries\InquiryResource;
use App\Models\Cms\CmsInquiry;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewInquiry extends ViewRecord
{
    protected static string $resource = InquiryResource::class;

    protected function getActions(): array
    {
        return [
            Action::make('mark_done')
                ->label(__('admin.cms.mark_done'))
                ->visible(fn (): bool => $this->record instanceof CmsInquiry && $this->record->status !== 'done' && InquiryResource::canEdit($this->record))
                ->action(function (): void {
                    /** @var CmsInquiry $record */
                    $record = $this->record;
                    $record->update(['status' => 'done']);
                }),
        ];
    }
}
