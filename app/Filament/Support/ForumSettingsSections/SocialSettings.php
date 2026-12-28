<?php

declare(strict_types=1);

namespace App\Filament\Support\ForumSettingsSections;

use App\Filament\Support\ForumAdmin;
use App\Support\Forum\Social\ForumMentions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;

final class SocialSettings
{
    private const GROUP = 'forum_social';

    /** @return list<Component> */
    public static function sections(): array
    {
        return [
            Section::make((string) __(self::GROUP.'.settings_section'))
                ->columns(2)
                ->collapsible()
                ->schema([
                    ForumAdmin::setting(self::GROUP, 'pm_enabled'),
                    ForumAdmin::setting(self::GROUP, 'pm_min_exp'),
                    ForumAdmin::setting(self::GROUP, 'pm_daily_limit', 10000),
                    ForumAdmin::setting(self::GROUP, 'pm_stranger_limit', 1000),
                    ForumAdmin::setting(self::GROUP, 'mention_limit', ForumMentions::MAX_LIMIT),
                    ForumAdmin::setting(self::GROUP, 'online_minutes', 1440)->minValue(1),
                ]),
        ];
    }
}
