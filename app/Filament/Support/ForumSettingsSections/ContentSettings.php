<?php

declare(strict_types=1);

namespace App\Filament\Support\ForumSettingsSections;

use App\Filament\Support\ForumAdmin;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;

final class ContentSettings
{
    private const KEYS = [
        'attachment_enabled' => null,
        'attachment_max_kb' => 20480,
        'attachment_max_files' => 10,
        'attachment_max_cost' => 1000000,
        'attachment_author_percent' => 100,
        'tag_limit' => 20,
        'draft_limit' => 200,
        'revision_limit' => 100,
        'hide_enabled' => null,
        'read_exp_enabled' => null,
    ];

    /** @return list<Component> */
    public static function sections(): array
    {
        $fields = [];
        foreach (self::KEYS as $key => $max) {
            $fields[] = ForumAdmin::setting('forum_content', $key, $max);
        }

        return [
            Section::make((string) __('forum_content.settings_section'))
                ->columns(2)
                ->collapsible()
                ->schema($fields),
        ];
    }
}
