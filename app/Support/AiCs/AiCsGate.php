<?php

declare(strict_types=1);

namespace App\Support\AiCs;

use App\Support\AppModules;
use App\Support\SiteKind;
use App\Support\TableExists;

final class AiCsGate
{
    public static function kindAllows(): bool
    {
        return in_array(SiteKind::current(), [
            SiteKind::OFFICIAL,
            SiteKind::LANDING,
            SiteKind::SHOP,
            SiteKind::FORUM_SHOP,
        ], true);
    }

    public static function widgetVisible(): bool
    {
        return self::kindAllows() && self::tablesReady() && AiCsSettings::enabled();
    }

    public static function apiOpen(): bool
    {
        return self::widgetVisible();
    }

    public static function tablesReady(): bool
    {
        return TableExists::has('ai_cs_settings') && TableExists::has('ai_cs_sessions');
    }

    public static function storefront(): bool
    {
        return AppModules::hasStorefront();
    }
}
