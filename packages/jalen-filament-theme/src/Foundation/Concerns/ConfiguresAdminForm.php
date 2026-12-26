<?php

namespace Jalen\FilamentTheme\Foundation\Concerns;

use Filament\Schemas\Schema;
use Jalen\FilamentTheme\FormLayout;
use Jalen\FilamentTheme\JalenStyleTheme;

trait ConfiguresAdminForm
{
  /**
   * @param  array<int, mixed>  $components
   */
  protected static function adminForm(
    Schema $schema,
    array $components,
    FormLayout|string $layout = FormLayout::Block,
  ): Schema {
    return JalenStyleTheme::applyFormLayout($schema, $layout, $components);
  }
}
