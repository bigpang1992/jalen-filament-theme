<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminRoles;

use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Jalen\FilamentTheme\Forms\Components\TreeCheckbox;
use Jalen\FilamentTheme\Foundation\Concerns\ConfiguresAdminForm;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;
use Jalen\FilamentTheme\Foundation\Concerns\TranslatesAdminLabels;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Resources\AdminRoles\Pages\CreateAdminRole;
use Jalen\FilamentTheme\Foundation\Resources\AdminRoles\Pages\EditAdminRole;
use Jalen\FilamentTheme\Foundation\Resources\AdminRoles\Pages\ListAdminRoles;
use Jalen\FilamentTheme\Foundation\Support\AdminMenus;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;
use Jalen\FilamentTheme\Foundation\Support\ClusterSubMenuAccess;
use Jalen\FilamentTheme\JalenForm;

/**
 * 角色管理：角色 CRUD + 树形模块权限勾选 + 树形菜单绑定。
 *
 * administrator 为超级管理员：不可删除、标识不可改、权限/菜单视为全量。
 */
class AdminRoleResource extends Resource
{
    use ConfiguresAdminForm;
    use HasResourcePermissions;
    use TranslatesAdminLabels;

    protected static string $permissionPrefix = 'roles';

    protected static string $adminLabelKey = 'roles';

    protected static string $adminGroupKey = 'rbac';

    protected static ?string $model = AdminRole::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 81;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        $isSuperAdmin = static fn (?AdminRole $record): bool => $record?->slug === 'administrator';

        return JalenForm::schema($schema, [
            JalenForm::fieldset('基本信息', [
                TextInput::make('name')
                    ->label('角色名称')
                    ->required()
                    ->maxLength(50),
                TextInput::make('slug')
                    ->label('角色标识')
                    ->required()
                    ->maxLength(50)
                    ->alphaDash()
                    ->unique(ignoreRecord: true)
                    ->disabled($isSuperAdmin)
                    ->helperText('英文小写；administrator 为超管保留'),
            ]),
            JalenForm::fieldset('权限分配', [
                TreeCheckbox::make('permission_ids')
                    ->hiddenLabel()
                    ->nodes(static fn (): array => AdminPermissions::groupedTreeFromDatabase())
                    ->searchPlaceholder('搜索模块、权限名称或标识…')
                    ->helperText('按树形模块勾选；勾选父节点可一键全选/取消其下全部权限，点击三角可展开或收起')
                    ->disabled($isSuperAdmin)
                    ->columnSpanFull(),
            ], 1),
            JalenForm::fieldset('菜单分配', [
                TreeCheckbox::make('menu_ids')
                    ->hiddenLabel()
                    ->nodes(static fn (): array => self::menuTree())
                    ->autoSelectAncestors()
                    ->searchPlaceholder('搜索菜单名称或路径…')
                    ->hiddenToggleLabel('显示隐藏菜单')
                    ->helperText('默认仅展示侧栏可见菜单；隐藏项已勾选时自动保留，也可点击上方按钮展开核对。页面操作仍受权限点约束，超管始终可见全部启用菜单')
                    ->disabled($isSuperAdmin)
                    ->columnSpanFull(),
            ], 1),
        ]);
    }

    /**
     * 角色菜单分配树（支持任意层级）：自动把 Filament Cluster 下的页面/资源归位到对应聚合入口节点下，
     * 即使这些子页在 admin_menu 中设为 show=0（仅在 Cluster 顶部子导航展示），也直接作为三级节点呈现。
     *
     * @return list<array<string, mixed>>
     */
    public static function menuTree(): array
    {
        $menus = AdminMenus::constrainActiveModules(AdminMenu::query())
            ->orderBy('order')
            ->orderBy('id')
            ->get(['id', 'parent_id', 'order', 'title', 'uri', 'show']);

        $byUri = [];
        foreach ($menus as $menu) {
            $uri = self::normalizeMenuUri($menu->uri);
            if ($uri !== null) {
                $byUri[$uri] = $menu;
            }
        }

        $clusterMap = ClusterSubMenuAccess::subPageMap();
        $reparentedIds = [];
        foreach ($clusterMap as $subPages) {
            foreach ($subPages as $sub) {
                $matched = $byUri[$sub['uri']] ?? null;
                if ($matched !== null) {
                    $reparentedIds[(int) $matched->id] = true;
                }
            }
        }

        $byParent = $menus->toBase()->groupBy(static fn (AdminMenu $menu): int => (int) $menu->parent_id);

        return self::buildMenuNodes($byParent, 0, $clusterMap, $byUri, $reparentedIds);
    }

    /**
     * @param  Collection<int, Collection<int, AdminMenu>>  $byParent
     * @param  array<string, list<array{class: class-string, label: string, uri: string, sort: int}>>  $clusterMap
     * @param  array<string, AdminMenu>  $byUri
     * @param  array<int, true>  $reparentedIds
     * @return list<array<string, mixed>>
     */
    private static function buildMenuNodes(
        Collection $byParent,
        int $parentId,
        array $clusterMap,
        array $byUri,
        array $reparentedIds,
    ): array {
        $nodes = [];
        $hiddenBadge = __('jalen-filament-theme::foundation.tree_checkbox.hidden_badge');

        foreach ($byParent->get($parentId, collect()) as $menu) {
            $id = (int) $menu->id;
            if (isset($reparentedIds[$id])) {
                continue;
            }

            $rawUri = self::normalizeMenuUri($menu->uri);
            $hidden = ! $menu->show;
            $children = self::buildMenuNodes($byParent, $id, $clusterMap, $byUri, $reparentedIds);

            if ($rawUri !== null && isset($clusterMap[$rawUri])) {
                $existingChildUris = array_flip(array_filter(array_map(
                    static fn (array $node): ?string => isset($node['meta']) ? ltrim((string) $node['meta'], '/') : null,
                    $children,
                )));

                foreach ($clusterMap[$rawUri] as $sub) {
                    if (isset($existingChildUris[$sub['uri']])) {
                        continue;
                    }

                    $children[] = self::buildClusterSubNode($sub, $byUri[$sub['uri']] ?? null);
                }
            }

            $nodes[] = [
                'key' => 'menu:'.$id,
                'id' => $id,
                'label' => (string) $menu->title,
                'meta' => $rawUri !== null ? '/'.$rawUri : null,
                'badge' => $hidden ? $hiddenBadge : null,
                'hidden' => $hidden,
                'selectable' => true,
                'children' => $children,
            ];
        }

        return $nodes;
    }

    /**
     * @param  array{class: class-string, label: string, uri: string, sort: int}  $sub
     * @return array<string, mixed>
     */
    private static function buildClusterSubNode(array $sub, ?AdminMenu $menu): array
    {
        if ($menu !== null) {
            return [
                'key' => 'menu:'.$menu->id,
                'id' => (int) $menu->id,
                'label' => (string) $menu->title,
                'meta' => '/'.$sub['uri'],
                'badge' => __('jalen-filament-theme::foundation.tree_checkbox.subpage_badge'),
                'hidden' => false,
                'selectable' => true,
                'children' => [],
            ];
        }

        return [
            'key' => 'cluster-sub:'.$sub['uri'],
            'id' => null,
            'label' => $sub['label'],
            'meta' => '/'.$sub['uri'],
            'badge' => __('jalen-filament-theme::foundation.tree_checkbox.permission_only_badge'),
            'hidden' => false,
            'selectable' => false,
            'children' => [],
        ];
    }

    private static function normalizeMenuUri(mixed $uri): ?string
    {
        if (! is_string($uri)) {
            return null;
        }

        $trimmed = ltrim(trim($uri), '/');

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * @return array<int, string>
     */
    public static function menuOptions(): array
    {
        $options = [];
        $roots = AdminMenus::constrainActiveModules(AdminMenu::query())
            ->where('parent_id', 0)
            ->orderBy('order')
            ->with(['children' => fn ($q) => AdminMenus::constrainActiveModules($q)->orderBy('order')])
            ->get();

        foreach ($roots as $root) {
            $options[(int) $root->id] = (string) $root->title;

            foreach ($root->children as $child) {
                $options[(int) $child->id] = '　└ '.$child->title;
            }
        }

        return $options;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->columns([
                TextColumn::make('id')->label('ID')->sortable(),
                TextColumn::make('name')->label('角色名称')->searchable(),
                TextColumn::make('slug')->label('角色标识')->searchable(),
                TextColumn::make('users_count')->counts('users')->label('管理员数'),
                TextColumn::make('permissions_count')->counts('permissions')->label('权限数'),
                TextColumn::make('menus_count')->counts('menus')->label('菜单数'),
                TextColumn::make('updated_at')->label('更新时间')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->authorize(fn ($record): bool => static::canEdit($record)),
            ])
            ->toolbarActions(\Jalen\FilamentTheme\TableToolbar::actions([
                \Filament\Actions\DeleteBulkAction::make()
                    ->label('批量删除')
                    ->authorize(fn (): bool => static::canDeleteAny())
                    ->authorizeIndividualRecords(fn ($record): bool => static::canDelete($record)),
            ], \Jalen\FilamentTheme\TableToolbar::createAction('新建角色')));
    }

    public static function canEdit(Model $record): bool
    {
        $actor = auth(\Jalen\FilamentTheme\Foundation\FoundationConfig::$guard)->user();

        if (! $actor?->hasPermission('roles.update')) {
            return false;
        }

        if ($record instanceof AdminRole && $record->slug === 'administrator' && ! $actor->isSuperAdmin()) {
            return false;
        }

        return true;
    }

    public static function canDelete(Model $record): bool
    {
        return $record instanceof AdminRole
            && $record->slug !== 'administrator'
            && static::adminHasPermission('delete');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdminRoles::route('/'),
            'create' => CreateAdminRole::route('/create'),
            'edit' => EditAdminRole::route('/{record}/edit'),
        ];
    }
}
