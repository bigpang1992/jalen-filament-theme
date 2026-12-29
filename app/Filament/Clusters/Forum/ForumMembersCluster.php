<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Forum;

use App\Filament\Clusters\AppCluster;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class ForumMembersCluster extends AppCluster
{
    protected static string $appModule = 'forum';

    protected static ?string $navigationGroupKey = 'members';

    protected static string $clusterKey = 'forum_members';

    protected static ?string $slug = 'forum/cluster-members';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;
}
