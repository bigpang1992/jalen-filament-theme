<?php

namespace Jalen\FilamentTheme\Foundation\Concerns;

use Filament\Support\Enums\Width;

trait HasFullWidthForm
{
  public function getMaxContentWidth(): Width|string|null
  {
    return Width::Full;
  }
}
