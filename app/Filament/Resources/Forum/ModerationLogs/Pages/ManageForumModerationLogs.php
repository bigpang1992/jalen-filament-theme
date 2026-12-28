<?php

namespace App\Filament\Resources\Forum\ModerationLogs\Pages;

use App\Filament\Resources\Forum\ModerationLogs\ForumModerationLogResource;
use App\Filament\Support\ManageForumRecords;

class ManageForumModerationLogs extends ManageForumRecords
{
    protected static string $resource = ForumModerationLogResource::class;
}
