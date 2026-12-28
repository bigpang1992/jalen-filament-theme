<?php

namespace App\Filament\Resources\Forum\ThreadTypes\Pages;

use App\Filament\Resources\Forum\ThreadTypes\ForumThreadTypeResource;
use App\Filament\Support\ManageForumRecords;

class ManageForumThreadTypes extends ManageForumRecords
{
    protected static string $resource = ForumThreadTypeResource::class;
}
