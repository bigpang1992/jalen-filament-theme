<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Filament\Concerns\GatesAppModule;
use Filament\Resources\Resource;

/** 论坛扩展后台资源：$labelKey 指向扩展语言文件中的完整键。 */
abstract class ForumExtensionResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'forum';

    protected static string $permissionPrefix = 'forum';

    protected static string $labelKey;

    public static function getNavigationLabel(): string
    {
        return (string) __(static::$labelKey);
    }

    public static function getModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }
}
