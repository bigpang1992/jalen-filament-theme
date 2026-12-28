<?php

namespace App\Filament\Resources\Forum\Posts\Pages;

use App\Filament\Resources\Forum\Posts\ForumPostResource;
use App\Filament\Support\ManageForumRecords;

class ManageForumPosts extends ManageForumRecords
{
    protected static string $resource = ForumPostResource::class;
}
