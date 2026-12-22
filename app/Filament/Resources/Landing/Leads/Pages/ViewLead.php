<?php

namespace App\Filament\Resources\Landing\Leads\Pages;

use App\Filament\Resources\Landing\Leads\LeadResource;
use App\Models\Landing\LandingLead;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewLead extends ViewRecord
{
    protected static string $resource = LeadResource::class;

    protected function getActions(): array
    {
        return [
            Action::make('mark_done')
                ->label(__('admin.cms.mark_done'))
                ->visible(fn (): bool => $this->record instanceof LandingLead && $this->record->status !== 'done' && LeadResource::canEdit($this->record))
                ->action(function (): void {
                    /** @var LandingLead $record */
                    $record = $this->record;
                    $record->update(['status' => 'done']);
                }),
        ];
    }
}
