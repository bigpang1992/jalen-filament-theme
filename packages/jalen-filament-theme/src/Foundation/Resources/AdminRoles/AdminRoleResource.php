<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminRoles;

use Jalen\FilamentTheme\Foundation\Concerns\ConfiguresAdminForm;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;
use Jalen\FilamentTheme\Foundation\Concerns\TranslatesAdminLabels;
use Jalen\FilamentTheme\Foundation\Resources\AdminRoles\Pages\CreateAdminRole;
use Jalen\FilamentTheme\Foundation\Resources\AdminRoles\Pages\EditAdminRole;
use Jalen\FilamentTheme\Foundation\Resources\AdminRoles\Pages\ListAdminRoles;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Support\AdminMenus;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * 角色管理：角色 CRUD + 按模块分组权限勾选 + 菜单绑定。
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
        $permissionSections = [];

        foreach (AdminPermissions::groupedOptionsFromDatabase() as $groupKey => $group) {
            if ($group['options'] === []) {
                continue;
            }

            $permissionSections[] = Section::make($group['label'])
                ->compact()
                ->collapsed()
                ->schema([
                    CheckboxList::make('permission_groups.'.$groupKey)
                        ->label('权限点')
                        ->options($group['options'])
                        ->columns([
                            'default' => 1,
                            'md' => 2,
                            'xl' => 3,
                        ])
                        ->bulkToggleable()
                        ->disabled(fn (?AdminRole $record): bool => $record?->slug === 'administrator'),
                ]);
        }

        return self::adminForm($schema, [
            Section::make('基本信息')
                ->compact()
                ->columns([
                    'default' => 1,
                    'md' => 2,
                ])
                ->schema([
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
                        ->disabled(fn (?AdminRole $record): bool => $record?->slug === 'administrator')
                        ->helperText('英文小写；administrator 为超管保留'),
                ]),
            Section::make('权限分配')
                ->compact()
                ->description('按模块分组勾选；超管始终全量权限')
                ->schema($permissionSections),
            Section::make('菜单分配')
                ->compact()
                ->description('控制侧栏可见入口；页面操作仍受权限点约束')
                ->schema([
                    \Jalen\FilamentTheme\ListboxField::make(
                        'menu_ids',
                        fn (): array => self::menuOptions(),
                        '侧栏菜单',
                    )
                        ->disabled(fn (?AdminRole $record): bool => $record?->slug === 'administrator')
                        ->helperText('超管始终可见全部启用菜单'),
                ]),
        ]);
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
                    ->authorize(fn (): bool => static::canDeleteAny()),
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
