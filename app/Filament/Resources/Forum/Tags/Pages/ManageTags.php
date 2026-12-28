<?php

namespace App\Filament\Resources\Forum\Tags\Pages;

use App\Filament\Resources\Forum\Tags\TagsResource;
use App\Filament\Support\ManageForumRecords;

class ManageTags extends ManageForumRecords
{
    protected static string $resource = TagsResource::class;
}
