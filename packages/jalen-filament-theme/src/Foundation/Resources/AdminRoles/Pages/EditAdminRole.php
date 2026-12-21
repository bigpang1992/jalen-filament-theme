<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminRoles\Pages;

use Jalen\FilamentTheme\Foundation\Concerns\HasFullWidthForm;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Jalen\FilamentTheme\Foundation\Models\AdminPermission;
use Jalen\FilamentTheme\Foundation\Resources\AdminRoles\AdminRoleResource;
use Jalen\FilamentTheme\Foundation\Support\AdminMenus;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAdminRole extends EditRecord
{
    use HasFullWidthForm;

    protected static string $resource = AdminRoleResource::class;

    /**
     * @var array<int, int>
     */
    protected array $permissionIds = [];

    /**
     * @var array<int, int>
     */
    protected array $menuIds = [];

    /**
     * @var array<int, int>
     */
    protected array $preservedPermissionIds = [];

    /**
     * @var array<int, int>
     */
    protected array $preservedMenuIds = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->authorize(fn ($record): bool => static::getResource()::canDelete($record)),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $grouped = [];

        if ($this->record->slug === 'administrator') {
            foreach (AdminPermissions::groupedOptionsFromDatabase() as $key => $group) {
                $grouped[$key] = array_map('intval', array_keys($group['options']));
            }
            $data['menu_ids'] = array_map('intval', array_keys(AdminRoleResource::menuOptions()));
        } else {
            foreach ($this->record->permissions as $permission) {
                $key = AdminPermissions::groupKey((string) $permission->slug);
                $grouped[$key][] = (int) $permission->id;
            }
            $data['menu_ids'] = $this->record->menus()->pluck('admin_menu.id')->all();
        }

        $data['permission_groups'] = $grouped;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->permissionIds = CreateAdminRole::flattenPermissionGroups($data['permission_groups'] ?? []);
        $this->menuIds = array_map('intval', $data['menu_ids'] ?? []);
        $this->preserveInactiveAssignments();

        unset($data['permission_groups'], $data['menu_ids']);

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->record->slug === 'administrator') {
            return;
        }

        $this->record->permissions()->sync(array_values(array_unique(array_merge(
            $this->permissionIds,
            $this->preservedPermissionIds,
        ))));
        $this->record->menus()->sync(array_values(array_unique(array_merge(
            $this->menuIds,
            $this->preservedMenuIds,
        ))));
    }

    private function preserveInactiveAssignments(): void
    {
        $activePermissionIds = AdminPermissions::constrainActiveQuery(AdminPermission::query())
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $activeMenuIds = AdminMenus::constrainActiveModules(AdminMenu::query())
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $this->preservedPermissionIds = $this->record->permissions()
            ->pluck('admin_permissions.id')
            ->map(fn ($id): int => (int) $id)
            ->reject(fn (int $id): bool => in_array($id, $activePermissionIds, true))
            ->values()
            ->all();
        $this->preservedMenuIds = $this->record->menus()
            ->pluck('admin_menu.id')
            ->map(fn ($id): int => (int) $id)
            ->reject(fn (int $id): bool => in_array($id, $activeMenuIds, true))
            ->values()
            ->all();
    }
}
