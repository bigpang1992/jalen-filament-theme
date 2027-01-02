<?php

namespace Jalen\FilamentTheme\Foundation\Concerns;

use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Support\ClusterSubMenuAccess;

/**
 * Filament 资源级 RBAC：按 {permissionPrefix}.view/create/update/delete 判定。
 *
 * Filament 5 的页面与内置 Action（Delete/Edit/View/批量删除）走 get*AuthorizationResponse()，
 * 不会回调 canDelete() 等覆盖；这里同时接管 Response 方法，并把 can*() 作为唯一判定源，
 * Resource 内对 canEdit()/canDelete() 的记录级覆盖（如禁止删超管）因此对动作也生效。
 * 权限放行后仍会走模型 Policy（若存在）。
 *
 * @property-read string $permissionPrefix
 */
trait HasResourcePermissions
{
    protected static function adminHasPermission(string $ability): bool
    {
        $user = FoundationConfig::authUser();

        if (! $user instanceof AdminUser || ! $user->hasPermission(static::$permissionPrefix.'.'.$ability)) {
            return false;
        }

        return ClusterSubMenuAccess::allows($user, static::class);
    }

    public static function canViewAny(): bool
    {
        return static::adminHasPermission('view');
    }

    public static function canView(Model $record): bool
    {
        return static::adminHasPermission('view');
    }

    public static function canCreate(): bool
    {
        return static::adminHasPermission('create');
    }

    public static function canEdit(Model $record): bool
    {
        return static::adminHasPermission('update');
    }

    public static function canEditAny(): bool
    {
        return static::adminHasPermission('update');
    }

    public static function canDelete(Model $record): bool
    {
        return static::adminHasPermission('delete');
    }

    public static function canDeleteAny(): bool
    {
        return static::adminHasPermission('delete');
    }

    public static function canForceDelete(Model $record): bool
    {
        return static::adminHasPermission('delete');
    }

    public static function canForceDeleteAny(): bool
    {
        return static::adminHasPermission('delete');
    }

    public static function canRestore(Model $record): bool
    {
        return static::adminHasPermission('update');
    }

    public static function canRestoreAny(): bool
    {
        return static::adminHasPermission('update');
    }

    public static function canReorder(): bool
    {
        return static::adminHasPermission('update');
    }

    public static function canReplicate(Model $record): bool
    {
        return static::adminHasPermission('create');
    }

    public static function getViewAnyAuthorizationResponse(): Response
    {
        return static::canViewAny() ? parent::getViewAnyAuthorizationResponse() : Response::deny();
    }

    public static function getViewAuthorizationResponse(Model $record): Response
    {
        return static::canView($record) ? parent::getViewAuthorizationResponse($record) : Response::deny();
    }

    public static function getCreateAuthorizationResponse(): Response
    {
        return static::canCreate() ? parent::getCreateAuthorizationResponse() : Response::deny();
    }

    public static function getEditAuthorizationResponse(Model $record): Response
    {
        return static::canEdit($record) ? parent::getEditAuthorizationResponse($record) : Response::deny();
    }

    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        return static::canDelete($record) ? parent::getDeleteAuthorizationResponse($record) : Response::deny();
    }

    public static function getDeleteAnyAuthorizationResponse(): Response
    {
        return static::canDeleteAny() ? parent::getDeleteAnyAuthorizationResponse() : Response::deny();
    }

    public static function getForceDeleteAuthorizationResponse(Model $record): Response
    {
        return static::canForceDelete($record) ? parent::getForceDeleteAuthorizationResponse($record) : Response::deny();
    }

    public static function getForceDeleteAnyAuthorizationResponse(): Response
    {
        return static::canForceDeleteAny() ? parent::getForceDeleteAnyAuthorizationResponse() : Response::deny();
    }

    public static function getRestoreAuthorizationResponse(Model $record): Response
    {
        return static::canRestore($record) ? parent::getRestoreAuthorizationResponse($record) : Response::deny();
    }

    public static function getRestoreAnyAuthorizationResponse(): Response
    {
        return static::canRestoreAny() ? parent::getRestoreAnyAuthorizationResponse() : Response::deny();
    }

    public static function getReorderAuthorizationResponse(): Response
    {
        return static::canReorder() ? parent::getReorderAuthorizationResponse() : Response::deny();
    }

    public static function getReplicateAuthorizationResponse(Model $record): Response
    {
        return static::canReplicate($record) ? parent::getReplicateAuthorizationResponse($record) : Response::deny();
    }
}
