<?php

declare(strict_types=1);

namespace App\Filament\Support\ForumSettingsSections;

use App\Filament\Support\ForumAdmin;
use Filament\Schemas\Components\Component;

final class PlaySettings
{
    /** @return list<Component> */
    public static function sections(): array
    {
        return [
            ForumAdmin::settingsSection('forum_play', [
                'rating_enabled',
                'rating_min_exp',
                'rating_max',
                'rating_daily_limit',
                'bounty_enabled',
                'bounty_max',
                'props_enabled',
                'medals_enabled',
            ]),
        ];
    }
}
