<?php

namespace App\Filament\Resources\Forum\Boards\Pages;

use App\Filament\Resources\Forum\Boards\ForumBoardResource;
use App\Filament\Support\ManageForumRecords;

class ManageForumBoards extends ManageForumRecords
{
    protected static string $resource = ForumBoardResource::class;
}
