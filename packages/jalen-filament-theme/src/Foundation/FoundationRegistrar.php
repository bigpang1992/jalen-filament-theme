<?php

namespace Jalen\FilamentTheme\Foundation;

use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Navigation\NavigationBuilder;
use Filament\Panel;
use Jalen\FilamentTheme\Foundation\Pages\AiSettings;
use Jalen\FilamentTheme\Foundation\Pages\ComponentLibrary;
use Jalen\FilamentTheme\Foundation\Pages\Dashboard;
use Jalen\FilamentTheme\Foundation\Pages\FilamentDocs;
use Jalen\FilamentTheme\Foundation\Pages\OpsStatus;
use Jalen\FilamentTheme\Foundation\Pages\SecurityOverview;
use Jalen\FilamentTheme\Foundation\Pages\SiteSettings;
use Jalen\FilamentTheme\Foundation\Resources\AdminMenus\AdminMenuResource;
use Jalen\FilamentTheme\Foundation\Resources\AdminPermissions\AdminPermissionResource;
use Jalen\FilamentTheme\Foundation\Resources\AdminRoles\AdminRoleResource;
use Jalen\FilamentTheme\Foundation\Resources\AdminUsers\AdminUserResource;
use Jalen\FilamentTheme\Foundation\Resources\Users\UserResource;
use Jalen\FilamentTheme\Foundation\Support\AdminMenuNavigation;

final class FoundationRegistrar
{
  /** @return list<class-string> */
  public static function resourceClasses(): array
  {
    $resources = [
      AdminUserResource::class,
      AdminRoleResource::class,
      AdminPermissionResource::class,
      AdminMenuResource::class,
    ];

    if (FoundationConfig::hasFrontUserModel()) {
      $resources[] = UserResource::class;
    }

    return $resources;
  }

  /** @return list<class-string> */
  public static function pageClasses(): array
  {
    return [
      Dashboard::class,
      SiteSettings::class,
      AiSettings::class,
      SecurityOverview::class,
      OpsStatus::class,
      ComponentLibrary::class,
      FilamentDocs::class,
    ];
  }

  public static function registerOnPanel(Panel $panel): void
  {
    $panel
      ->resources(static::resourceClasses())
      ->pages(static::pageClasses())
      ->navigation(
        fn (NavigationBuilder $builder): NavigationBuilder => AdminMenuNavigation::build($builder),
      );

    if ((bool) config('jalen-foundation.mfa.enabled', true)) {
      // 资料页（EditProfile）自动出现「身份验证器 App」区块；恢复码可在丢手机时登录
      $panel->multiFactorAuthentication(
        [AppAuthentication::make()->recoverable()],
        isRequired: (bool) config('jalen-foundation.mfa.required', false),
      );
    }
  }
}
