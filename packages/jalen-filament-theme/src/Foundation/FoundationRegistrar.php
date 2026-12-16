<?php

namespace Jalen\FilamentTheme\Foundation;

use Filament\Navigation\NavigationBuilder;
use Filament\Panel;
use Jalen\FilamentTheme\Foundation\Pages\AiSettings;
use Jalen\FilamentTheme\Foundation\Pages\ComponentLibrary;
use Jalen\FilamentTheme\Foundation\Pages\Dashboard;
use Jalen\FilamentTheme\Foundation\Pages\FilamentDocs;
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

    if (class_exists(FoundationConfig::frontUserModel())) {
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
  }
}