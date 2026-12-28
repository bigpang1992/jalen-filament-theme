<?php

namespace App\Filament\Resources\Forum\Threads\Pages;

use App\Filament\Resources\Forum\Threads\ForumThreadResource;
use App\Filament\Support\ManageForumRecords;

class ManageForumThreads extends ManageForumRecords
{
    protected static string $resource = ForumThreadResource::class;
}
