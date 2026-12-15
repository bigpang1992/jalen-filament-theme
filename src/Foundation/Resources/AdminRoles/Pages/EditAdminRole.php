<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminRoles\Pages;

use Jalen\FilamentTheme\Foundation\Concerns\HasFullWidthForm;
use Jalen\FilamentTheme\Foundation\Resources\AdminRoles\AdminRoleResource;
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

        unset($data['permission_groups'], $data['menu_ids']);

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->record->slug === 'administrator') {
            return;
        }

        $this->record->permissions()->sync($this->permissionIds);
        $this->record->menus()->sync($this->menuIds);
    }
}
