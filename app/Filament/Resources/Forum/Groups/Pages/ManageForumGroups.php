<?php

namespace App\Filament\Resources\Forum\Groups\Pages;

use App\Filament\Resources\Forum\Groups\ForumGroupResource;
use App\Filament\Support\ManageForumRecords;

class ManageForumGroups extends ManageForumRecords
{
    protected static string $resource = ForumGroupResource::class;
}
