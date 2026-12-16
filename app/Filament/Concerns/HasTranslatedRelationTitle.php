<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * RelationManager 标签页标题与 Create/空状态等用的 modelLabel 走 lang/admin.php。
 *
 * 使用方须声明：protected static string $titleTranslationKey = 'nav.xxx';
 */
trait HasTranslatedRelationTitle
{
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return static::translatedRelationLabel();
    }

    protected static function getModelLabel(): ?string
    {
        return static::translatedRelationLabel();
    }

    protected static function getPluralModelLabel(): ?string
    {
        return static::translatedRelationLabel();
    }

    protected static function translatedRelationLabel(): string
    {
        return (string) __('admin.'.static::$titleTranslationKey);
    }
}
