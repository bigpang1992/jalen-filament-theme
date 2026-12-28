<?php

namespace App\Filament\Resources\Forum\SensitiveWords\Pages;

use App\Filament\Resources\Forum\SensitiveWords\ForumSensitiveWordResource;
use App\Filament\Support\ManageForumRecords;

class ManageForumSensitiveWords extends ManageForumRecords
{
    protected static string $resource = ForumSensitiveWordResource::class;
}
