<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminRoles\Pages;

use Filament\Resources\Pages\CreateRecord;
use Jalen\FilamentTheme\Foundation\Concerns\HasFullWidthForm;
use Jalen\FilamentTheme\Foundation\Concerns\HasJalenCreateFormActions;
use Jalen\FilamentTheme\Foundation\Resources\AdminRoles\AdminRoleResource;

class CreateAdminRole extends CreateRecord
{
    use HasFullWidthForm;
    use HasJalenCreateFormActions;

    protected static string $resource = AdminRoleResource::class;

    /**
     * @var array<int, int>
     */
    protected array $permissionIds = [];

    /**
     * @var array<int, int>
     */
    protected array $menuIds = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->permissionIds = isset($data['permission_ids']) && is_array($data['permission_ids'])
            ? array_values(array_unique(array_map('intval', $data['permission_ids'])))
            : self::flattenPermissionGroups($data['permission_groups'] ?? []);
        $this->menuIds = array_values(array_unique(array_map('intval', $data['menu_ids'] ?? [])));

        unset($data['permission_ids'], $data['permission_groups'], $data['menu_ids']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->permissions()->sync($this->permissionIds);
        $this->record->menus()->sync($this->menuIds);
    }

    /**
     * @param  array<string, mixed>  $groups
     * @return array<int, int>
     */
    public static function flattenPermissionGroups(array $groups): array
    {
        $ids = [];

        foreach ($groups as $groupIds) {
            if (! is_array($groupIds)) {
                continue;
            }

            foreach ($groupIds as $id) {
                $ids[] = (int) $id;
            }
        }

        return array_values(array_unique($ids));
    }
}
