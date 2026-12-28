<?php

declare(strict_types=1);

namespace App\Support\Forum;

use Illuminate\Support\Facades\Route;

/** 论坛扩展入口。路由名是各扩展模块的固定契约。 */
final class ForumNav
{
    private const ACCOUNT = [
        'front.forum.my.messages' => 'messages',
        'front.forum.my.relations' => 'relations',
        'front.forum.my.drafts' => 'drafts',
        'front.forum.my.props' => 'my_props',
        'front.forum.my.earnings' => 'earnings',
        'front.forum.my.settings' => 'my_settings',
    ];

    private const DISCOVER = [
        'front.forum.guide' => 'guide',
        'front.forum.ranking' => 'ranking',
        'front.forum.tags' => 'tags',
        'front.forum.medals' => 'medals',
        'front.forum.props' => 'props',
        'front.forum.online' => 'online',
    ];

    private const SWITCHES = [
        'front.forum.my.messages' => 'pm_enabled',
        'front.forum.my.props' => 'props_enabled',
        'front.forum.props' => 'props_enabled',
        'front.forum.medals' => 'medals_enabled',
        'front.forum.tags' => 'tag_limit',
        'front.forum.my.drafts' => 'draft_limit',
    ];

    /** @return array<string, string> 路由名 => 文案 */
    public static function account(): array
    {
        return self::resolve(self::ACCOUNT);
    }

    /** @return array<string, string> 路由名 => 文案 */
    public static function discover(): array
    {
        return self::resolve(self::DISCOVER);
    }

    /**
     * @param  array<string, string>  $links
     * @return array<string, string>
     */
    private static function resolve(array $links): array
    {
        $out = [];
        foreach ($links as $route => $key) {
            $switch = self::SWITCHES[$route] ?? null;
            if (Route::has($route) && ($switch === null || ForumSettings::int($switch) > 0)) {
                $out[$route] = (string) __('front.forum.nav_'.$key);
            }
        }

        return $out;
    }
}
