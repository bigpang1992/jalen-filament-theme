<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminPermissions;

use Jalen\FilamentTheme\Foundation\Concerns\ConfiguresAdminForm;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;
use Jalen\FilamentTheme\Foundation\Concerns\TranslatesAdminLabels;
use Jalen\FilamentTheme\Foundation\Resources\AdminPermissions\Pages\CreateAdminPermission;
use Jalen\FilamentTheme\Foundation\Resources\AdminPermissions\Pages\EditAdminPermission;
use Jalen\FilamentTheme\Foundation\Resources\AdminPermissions\Pages\ListAdminPermissions;
use Jalen\FilamentTheme\Foundation\Models\AdminPermission;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;
use Jalen\FilamentTheme\TableColumnFilter;
use Jalen\FilamentTheme\TableCopyable;
use Jalen\FilamentTheme\TableQuickSearch;
use Alareqi\FilamentTree\Columns\TreeColumn;
use Jalen\FilamentTheme\Forms\Components\TreeSelect;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * 权限点管理：树形列表（模块父节点 + 动作子节点）+ CRUD。
 */
class AdminPermissionResource extends Resource
{
    use ConfiguresAdminForm;
    use HasResourcePermissions;
    use TranslatesAdminLabels;

    protected static string $permissionPrefix = 'permissions';

    protected static string $adminLabelKey = 'permissions';

    protected static string $adminGroupKey = 'rbac';

    protected static ?string $model = AdminPermission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 82;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return self::adminForm($schema, [
            Section::make('权限点')
                ->compact()
                ->columns([
                    'default' => 1,
                    'md' => 2,
                ])
                ->schema([
                    TextInput::make('name')
                        ->label('权限名称')
                        ->required()
                        ->maxLength(50),
                    TextInput::make('slug')
                        ->label('权限标识')
                        ->required()
                        ->maxLength(50)
                        ->unique(ignoreRecord: true)
                        ->regex('/^[a-z0-9_]+(\.[a-z0-9_]+)?$/')
                        ->helperText('建议 module.action，例如 settings.manage；模块父节点为 mod.settings')
                        ->disabled(fn (?AdminPermission $record): bool => $record !== null && AdminPermissions::isBaselineSlug((string) $record->slug))
                        ->dehydrated(),
                    TreeSelect::make('parent_id')
                        ->label('父级权限')
                        ->treeOptions(function (?AdminPermission $record): array {
                            return AdminPermissions::constrainActiveQuery(AdminPermission::query())
                                ->orderBy('order')
                                ->orderBy('id')
                                ->get()
                                ->when($record?->id, fn ($rows) => $rows->reject(
                                    fn (AdminPermission $permission): bool => (int) $permission->id === (int) $record->id
                                ))
                                ->map(fn (AdminPermission $permission): array => [
                                    'value' => (int) $permission->id,
                                    'parent' => ((int) $permission->parent_id) === 0 ? null : (int) $permission->parent_id,
                                    'label' => $permission->name.' ['.$permission->slug.']',
                                ])
                                ->values()
                                ->all();
                        })
                        ->placeholder('顶级（无父级）')
                        ->searchable()
                        ->nullable()
                        ->dehydrated()
                        ->formatStateUsing(fn ($state) => ((int) $state) === 0 ? null : (int) $state)
                        ->dehydrateStateUsing(fn ($state) => $state === null || $state === '' ? 0 : (int) $state),
                    TextInput::make('order')
                        ->label('排序')
                        ->numeric()
                        ->default(0)
                        ->required(),
                    TextInput::make('http_method')
                        ->label('HTTP Method')
                        ->maxLength(255)
                        ->helperText('遗留字段，本仓不按此做路由 ACL'),
                    TextInput::make('http_path')
                        ->label('HTTP Path')
                        ->maxLength(255)
                        ->helperText('遗留字段，本仓不按此做路由 ACL'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $table = $table
            ->columns([
                TreeColumn::make('name')
                    ->label(__('jalen-filament-theme::foundation.permissions.name'))
                    ->formatStateUsing(fn (?string $state, AdminPermission $record): string => AdminPermissions::listName($record))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $inner) use ($search): void {
                            $inner->where('name', 'like', '%'.$search.'%')
                                ->orWhere('slug', 'like', '%'.$search.'%');
                        });
                    }),
                TableCopyable::make('slug', __('jalen-filament-theme::foundation.permissions.slug'))
                    ->searchable(),
                TextColumn::make('kind')
                    ->label(__('jalen-filament-theme::foundation.permissions.type'))
                    ->badge()
                    ->state(fn (AdminPermission $record): string => AdminPermissions::isGroupRecord($record)
                        ? (string) __('jalen-filament-theme::foundation.permissions.type_group')
                        : (string) __('jalen-filament-theme::foundation.permissions.type_action'))
                    ->color(fn (AdminPermission $record): string => AdminPermissions::isGroupRecord($record) ? 'gray' : 'info'),
                TextColumn::make('order')
                    ->label(__('jalen-filament-theme::foundation.permissions.order'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('jalen-filament-theme::foundation.permissions.updated_at'))
                    ->dateTime('Y-m-d H:i')
                    ->toggleable(),
            ])
            ->filters([
                TableColumnFilter::equal('kind', __('jalen-filament-theme::foundation.permissions.filter_type'), [
                    'group' => __('jalen-filament-theme::foundation.permissions.type_group'),
                    'action' => __('jalen-filament-theme::foundation.permissions.type_action'),
                ])->query(function (Builder $query, array $data): Builder {
                    $value = (string) ($data['value'] ?? '');
                    if ($value === 'group') {
                        return $query->where(function (Builder $inner): void {
                            $inner->where('parent_id', 0)
                                ->orWhere('slug', 'like', 'mod.%');
                        });
                    }
                    if ($value === 'action') {
                        return $query->where('parent_id', '!=', 0)
                            ->where('slug', 'not like', 'mod.%');
                    }

                    return $query;
                }),
                SelectFilter::make('module')
                    ->label(__('jalen-filament-theme::foundation.permissions.filter_module'))
                    ->options(fn (): array => AdminPermissions::moduleFilterOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        $value = trim((string) ($data['value'] ?? ''));
                        if ($value === '') {
                            return $query;
                        }

                        return $query->where(function (Builder $inner) use ($value): void {
                            $inner->where('slug', AdminPermissions::moduleSlug($value))
                                ->orWhere('slug', 'like', $value.'.%');
                        });
                    }),
            ])
            ->reorderable('order')
            ->tree(
                parentColumn: 'parent_id',
                treeColumn: 'name',
                rootValue: 0,
                defaultExpanded: false,
                expandLabel: __('jalen-filament-theme::foundation.permissions.expand'),
                collapseLabel: __('jalen-filament-theme::foundation.permissions.collapse'),
            )
            ->recordActions([
                EditAction::make()
                    ->iconButton()
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->authorize(fn ($record): bool => static::canEdit($record)),
            ])
            ->toolbarActions(\Jalen\FilamentTheme\TableToolbar::actions([
                \Filament\Actions\DeleteBulkAction::make()
                    ->label('批量删除')
                    ->authorize(fn (): bool => static::canDeleteAny()),
            ]));

        $table = TableQuickSearch::apply($table, (string) __('jalen-filament-theme::foundation.permissions.search'));

        return TableColumnFilter::applyLayout($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return AdminPermissions::constrainActiveQuery(parent::getEloquentQuery());
    }

    public static function canDelete(Model $record): bool
    {
        if (! static::adminHasPermission('delete')) {
            return false;
        }

        if (! $record instanceof AdminPermission) {
            return false;
        }

        if (AdminPermissions::isBaselineSlug((string) $record->slug)) {
            return false;
        }

        return ! AdminPermission::query()->where('parent_id', $record->id)->exists();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdminPermissions::route('/'),
            'create' => CreateAdminPermission::route('/create'),
            'edit' => EditAdminPermission::route('/{record}/edit'),
        ];
    }
}
