<?php

namespace Jalen\FilamentTheme\Foundation\Concerns;

use Illuminate\Contracts\Support\Htmlable;

trait TranslatesAdminPageLabels
{
  public static function getNavigationLabel(): string
  {
    if (isset(static::$adminLabelKey) && is_string(static::$adminLabelKey) && static::$adminLabelKey !== '') {
      return __('jalen-filament-theme::foundation.nav.'.static::$adminLabelKey);
    }

    return static::$navigationLabel ?? parent::getNavigationLabel();
  }

  public function getTitle(): string|Htmlable
  {
    if (isset(static::$adminLabelKey) && is_string(static::$adminLabelKey) && static::$adminLabelKey !== '') {
      return __('jalen-filament-theme::foundation.nav.'.static::$adminLabelKey);
    }

    return static::$title ?? parent::getTitle();
  }
}
