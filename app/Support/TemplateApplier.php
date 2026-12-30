<?php

declare(strict_types=1);

namespace App\Support;

use App\Contracts\TemplateTargetApplier;
use Database\Seeders\ShopSiteSeeder;

/**
 * 模板应用门面：通过 TemplateTargetApplier 契约分发至各业务域。
 */
final class TemplateApplier
{
    public const PROVIDER_TAG = 'templates.appliers';

    public static function apply(string $slug): void
    {
        $kind = SiteKind::current();

        /** @var iterable<TemplateTargetApplier> $appliers */
        $appliers = app()->tagged(self::PROVIDER_TAG);
        foreach ($appliers as $applier) {
            if ($applier->supports($kind)) {
                $applier->apply($slug);
            }
        }

        if ($kind === SiteKind::SHOP && class_exists(ShopSiteSeeder::class)) {
            (new ShopSiteSeeder)->run();
        }
        if ($kind === SiteKind::FORUM_SHOP) {
            SiteSeeder::seedForCurrentKind();
        }
    }
}
