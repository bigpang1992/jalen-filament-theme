<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminMenus\Pages;

use Jalen\FilamentTheme\Foundation\Concerns\ConfiguresAdminTreeToolbar;
use Jalen\FilamentTheme\Foundation\Resources\AdminMenus\AdminMenuResource;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Alareqi\FilamentTree\Concerns\InteractsWithTreeTable;
use BackedEnum;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class ListAdminMenus extends ListRecords
{
    use ConfiguresAdminTreeToolbar;
    use InteractsWithTreeTable {
        ConfiguresAdminTreeToolbar::configureTreeExpandAllAction insteadof InteractsWithTreeTable;
        ConfiguresAdminTreeToolbar::configureTreeCollapseAllAction insteadof InteractsWithTreeTable;
        ConfiguresAdminTreeToolbar::configureTreeReorderAction insteadof InteractsWithTreeTable;
    }

    protected static string $resource = AdminMenuResource::class;

    /**
     * 标题旁用菜单自身 icon（与侧栏一致）；无则回退包默认文件夹/文档图标。
     */
    public function getTreeExpandedIcon(Model $record): string|BackedEnum
    {
        return $this->menuIcon($record) ?? Heroicon::OutlinedFolderOpen;
    }

    public function getTreeCollapsedIcon(Model $record): string|BackedEnum
    {
        return $this->menuIcon($record) ?? Heroicon::OutlinedFolder;
    }

    public function getTreeLeafIcon(Model $record): string|BackedEnum
    {
        return $this->menuIcon($record) ?? Heroicon::OutlinedDocumentText;
    }

    private function menuIcon(Model $record): ?string
    {
        if (! $record instanceof AdminMenu) {
            return null;
        }

        $icon = trim((string) ($record->icon ?? ''));

        return $icon !== '' ? $icon : null;
    }
}
