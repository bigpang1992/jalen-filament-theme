<?php

namespace App\Filament\Resources\Cms\Channels\Pages;

use App\Filament\Resources\Cms\Channels\ChannelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageChannels extends ManageRecords
{
    protected static string $resource = ChannelResource::class;

    protected function getActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
