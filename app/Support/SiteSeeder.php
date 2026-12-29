<?php

namespace App\Support;

use Database\Seeders\AiCsSeeder;
use Database\Seeders\ForumShopSiteSeeder;
use Database\Seeders\FrontI18nSeeder;
use Database\Seeders\LandingSiteSeeder;
use Database\Seeders\OfficialSiteSeeder;
use Database\Seeders\ShopSiteSeeder;

final class SiteSeeder
{
    public static function seedForCurrentKind(): void
    {
        $kind = SiteKind::current();

        if ($kind === SiteKind::OFFICIAL && class_exists(OfficialSiteSeeder::class)) {
            (new OfficialSiteSeeder)->run();
        }

        if ($kind === SiteKind::LANDING) {
            if (class_exists(OfficialSiteSeeder::class)) {
                (new OfficialSiteSeeder)->run();
            }
            if (class_exists(LandingSiteSeeder::class)) {
                (new LandingSiteSeeder)->run();
            }
        }

        if ($kind === SiteKind::SHOP && class_exists(ShopSiteSeeder::class)) {
            (new ShopSiteSeeder)->run();
        }

        if ($kind === SiteKind::FORUM_SHOP) {
            (new ShopSiteSeeder)->run();
            (new ForumShopSiteSeeder)->run();
        }

        if (in_array($kind, [SiteKind::OFFICIAL, SiteKind::LANDING], true) && class_exists(FrontI18nSeeder::class)) {
            (new FrontI18nSeeder)->run();
        }

        if (class_exists(AiCsSeeder::class)) {
            (new AiCsSeeder)->run();
        }
    }
}
