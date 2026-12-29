<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Forum;

use App\Filament\Clusters\AppCluster;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class ForumCommerceCluster extends AppCluster
{
    protected static string $appModule = 'forum';

    protected static string $clusterKey = 'forum_commerce';

    protected static ?string $slug = 'forum/cluster-commerce';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;
}
