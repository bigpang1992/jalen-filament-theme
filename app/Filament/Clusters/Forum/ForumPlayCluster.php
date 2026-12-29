<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Forum;

use App\Filament\Clusters\AppCluster;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class ForumPlayCluster extends AppCluster
{
    protected static string $appModule = 'forum';

    protected static string $clusterKey = 'forum_play';

    protected static ?string $slug = 'forum/cluster-play';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;
}
