<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Forum;

use App\Filament\Clusters\AppCluster;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class ForumContentCluster extends AppCluster
{
    protected static string $appModule = 'forum';

    protected static string $clusterKey = 'forum_content';

    protected static ?string $slug = 'forum/cluster-content';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;
}
