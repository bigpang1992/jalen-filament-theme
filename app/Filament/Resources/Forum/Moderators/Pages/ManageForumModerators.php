<?php

namespace App\Filament\Resources\Forum\Moderators\Pages;

use App\Filament\Resources\Forum\Moderators\ForumModeratorResource;
use App\Filament\Support\ManageForumRecords;

class ManageForumModerators extends ManageForumRecords
{
    protected static string $resource = ForumModeratorResource::class;
}
