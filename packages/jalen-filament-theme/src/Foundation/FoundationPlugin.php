<?php

namespace Jalen\FilamentTheme\Foundation;

use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * Foundation 后台基础模块插件（RBAC、菜单、系统页）。
 */
class FoundationPlugin implements Plugin
{
  protected ?string $guard = null;

  public static function make(): static
  {
    return app(static::class);
  }

  public function getId(): string
  {
    return 'jalen-foundation';
  }

  public function guard(string $guard): static
  {
    $this->guard = $guard;

    return $this;
  }

  public function register(Panel $panel): void
  {
    if (filled($this->guard)) {
      FoundationConfig::$guard = $this->guard;
    }

    FoundationRegistrar::registerOnPanel($panel);
  }

  public function boot(Panel $panel): void
  {
    //
  }
}
