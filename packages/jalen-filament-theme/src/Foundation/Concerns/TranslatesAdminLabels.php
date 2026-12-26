<?php

namespace Jalen\FilamentTheme\Foundation\Concerns;

use UnitEnum;

trait TranslatesAdminLabels
{
  public static function getNavigationLabel(): string
  {
    if (isset(static::$adminLabelKey) && is_string(static::$adminLabelKey) && static::$adminLabelKey !== '') {
      return (string) __('jalen-filament-theme::foundation.nav.'.static::$adminLabelKey);
    }

    return static::$navigationLabel ?? static::getTitleCasePluralModelLabel();
  }

  public static function getModelLabel(): string
  {
    if (isset(static::$adminLabelKey) && is_string(static::$adminLabelKey) && static::$adminLabelKey !== '') {
      $translated = __('jalen-filament-theme::foundation.model.'.static::$adminLabelKey);

      if ($translated !== 'jalen-filament-theme::foundation.model.'.static::$adminLabelKey) {
        return $translated;
      }
    }

    return parent::getModelLabel();
  }

  public static function getPluralModelLabel(): string
  {
    if (isset(static::$adminLabelKey) && is_string(static::$adminLabelKey) && static::$adminLabelKey !== '') {
      $translated = __('jalen-filament-theme::foundation.nav.'.static::$adminLabelKey);

      if ($translated !== 'jalen-filament-theme::foundation.nav.'.static::$adminLabelKey) {
        return $translated;
      }
    }

    return parent::getPluralModelLabel();
  }

  public static function getNavigationGroup(): string|UnitEnum|null
  {
    if (isset(static::$adminGroupKey) && is_string(static::$adminGroupKey) && static::$adminGroupKey !== '') {
      return (string) __('jalen-filament-theme::foundation.group.'.static::$adminGroupKey);
    }

    return static::$navigationGroup;
  }
}
