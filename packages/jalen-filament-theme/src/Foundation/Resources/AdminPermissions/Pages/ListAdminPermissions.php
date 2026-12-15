<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminPermissions\Pages;

use Jalen\FilamentTheme\Foundation\Concerns\ConfiguresAdminTreeToolbar;
use Jalen\FilamentTheme\Foundation\Resources\AdminPermissions\AdminPermissionResource;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;
use Alareqi\FilamentTree\Concerns\InteractsWithTreeTable;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListAdminPermissions extends ListRecords
{
    use ConfiguresAdminTreeToolbar;
    use InteractsWithTreeTable {
        ConfiguresAdminTreeToolbar::configureTreeExpandAllAction insteadof InteractsWithTreeTable;
        ConfiguresAdminTreeToolbar::configureTreeCollapseAllAction insteadof InteractsWithTreeTable;
        ConfiguresAdminTreeToolbar::configureTreeReorderAction insteadof InteractsWithTreeTable;
    }

    protected static string $resource = AdminPermissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync')
                ->label('同步基线权限点')
                ->icon('heroicon-o-arrow-path')
                ->requiresConfirmation()
                ->modalHeading('同步代码侧基线权限点')
                ->modalDescription('会把 AdminPermissions::definitions() 写入数据库，并补授超级管理员全部权限（含自定义点）。不会删除自定义权限点。')
                ->action(function (): void {
                    AdminPermissions::sync();

                    Notification::make()
                        ->title('基线权限点已同步')
                        ->success()
                        ->send();
                }),
        ];
    }
}
