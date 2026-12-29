<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Forum;

use App\Filament\Clusters\AppCluster;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class ForumStructureCluster extends AppCluster
{
    protected static string $appModule = 'forum';

    protected static string $clusterKey = 'forum_structure';

    protected static ?string $slug = 'forum/cluster-structure';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;
}
