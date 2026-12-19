<?php

namespace App\Filament\Resources\Landing\Leads\Pages;

use App\Filament\Resources\Landing\Leads\LeadResource;
use Filament\Resources\Pages\ListRecords;

class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;
}
