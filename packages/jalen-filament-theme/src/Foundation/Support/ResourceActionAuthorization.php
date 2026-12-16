<?php

namespace Jalen\FilamentTheme\Foundation\Support;

use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Resources\Pages\Page as ResourcePage;
use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Model;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;

/**
 * 自定义 Action（如表格里的「切换可见」「审批」）默认不鉴权；
 * 挂在使用 HasResourcePermissions 的 Resource 页面 / RelationManager 上时，
 * 有 ->action() 闭包的普通 Action / BulkAction 统一要求 {prefix}.update。
 * 内置 Create/Edit/Delete 等子类走 Resource 的 get*AuthorizationResponse()，这里不碰。
 * 单个 Action 显式 ->authorize() / ->visible() 会覆盖或叠加本默认。
 */
final class ResourceActionAuthorization
{
  public static function register(): void
  {
    Action::configureUsing(static function (Action $action): void {
      if (! in_array($action::class, [Action::class, BulkAction::class], true)) {
        return;
      }

      $action->authorize(static fn (): bool => self::allows($action));
    });
  }

  public static function allows(Action $action): bool
  {
    if (! $action->hasAction()) {
      return true;
    }

    $livewire = $action->getLivewire();

    if ($livewire instanceof RelationManager) {
      $resource = self::resourceOfPage($livewire->getPageClass());

      return $resource === null || $resource::canEditAny();
    }

    $resource = $livewire instanceof ResourcePage ? self::resourceOfPage($livewire::class) : null;

    if ($resource === null) {
      return true;
    }

    $record = $action->getRecord();

    return $record instanceof Model ? $resource::canEdit($record) : $resource::canEditAny();
  }

  /** @return class-string|null 仅返回接了 HasResourcePermissions 的 Resource */
  private static function resourceOfPage(?string $pageClass): ?string
  {
    if ($pageClass === null || ! is_subclass_of($pageClass, ResourcePage::class)) {
      return null;
    }

    $resource = $pageClass::getResource();

    return in_array(HasResourcePermissions::class, class_uses_recursive($resource), true) ? $resource : null;
  }
}
