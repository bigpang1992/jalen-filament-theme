<?php

namespace App\Filament\Resources\Forum\UserMedals\Pages;

use App\Filament\Resources\Forum\UserMedals\UserMedalsResource;
use App\Filament\Support\ForumPlayAdmin;
use App\Filament\Support\ManageForumRecords;

class ManageUserMedals extends ManageForumRecords
{
    protected static string $resource = UserMedalsResource::class;

    protected function getHeaderActions(): array
    {
        return [ForumPlayAdmin::grantMedalAction(false)];
    }
}
