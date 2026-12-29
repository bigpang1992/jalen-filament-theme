<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Forum;

use App\Filament\Clusters\AppCluster;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class ForumModerationCluster extends AppCluster
{
    protected static string $appModule = 'forum';

    protected static string $clusterKey = 'forum_moderation';

    protected static ?string $slug = 'forum/cluster-moderation';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;
}
