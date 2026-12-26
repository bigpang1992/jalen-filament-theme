<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminMenus;

use Alareqi\FilamentTree\Columns\TreeColumn;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Jalen\FilamentTheme\Forms\Components\TreeSelect;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;
use Jalen\FilamentTheme\Foundation\Concerns\TranslatesAdminLabels;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Jalen\FilamentTheme\Foundation\Resources\AdminMenus\Pages\CreateAdminMenu;
use Jalen\FilamentTheme\Foundation\Resources\AdminMenus\Pages\EditAdminMenu;
use Jalen\FilamentTheme\Foundation\Resources\AdminMenus\Pages\ListAdminMenus;
use Jalen\FilamentTheme\Foundation\Support\AdminLocale;
use Jalen\FilamentTheme\Foundation\Support\AdminMenuNavigation;
use Jalen\FilamentTheme\Foundation\Support\AdminMenus;
use Jalen\FilamentTheme\IconPicker;
use Jalen\FilamentTheme\JalenForm;
use Jalen\FilamentTheme\TableColumnFilter;
use Jalen\FilamentTheme\TableCopyable;
use Jalen\FilamentTheme\TableQuickSearch;

/**
 * 侧栏菜单 CRUD：树形列表（可折叠/拖拽排序）+ 父子 TreeSelect。
 */
class AdminMenuResource extends Resource
{
    use HasResourcePermissions;
    use TranslatesAdminLabels;

    protected static string $permissionPrefix = 'menus';

    protected static string $adminLabelKey = 'menus';

    protected static string $adminGroupKey = 'rbac';

    protected static ?string $model = AdminMenu::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 83;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        // JL-FORM-ROW：Filament Fieldset + 响应式 columns（字段均分，无需手写 12 栅格 span）
        return JalenForm::make($schema)
            ->row([
                TextInput::make('title')
                    ->label(__('jalen-filament-theme::foundation.menus.title'))
                    ->required()
                    ->maxLength(50)
                    ->helperText(__('jalen-filament-theme::foundation.menus.title_helper')),
                ...self::titleI18nInputs(),
            ], __('jalen-filament-theme::foundation.menus.row_titles'))
            ->row([
                TextInput::make('uri')
                    ->label(__('jalen-filament-theme::foundation.menus.uri'))
                    ->maxLength(50)
                    ->helperText(__('jalen-filament-theme::foundation.menus.uri_helper')),
                IconPicker::make('icon', __('jalen-filament-theme::foundation.menus.icon'))
                    ->maxLength(80)
                    ->helperText(__('jalen-filament-theme::foundation.menus.icon_helper')),
                self::parentSelect(),
            ], __('jalen-filament-theme::foundation.menus.row_structure'))
            ->row([
                TextInput::make('order')
                    ->label(__('jalen-filament-theme::foundation.menus.order'))
                    ->numeric()
                    ->default(0)
                    ->required()
                    ->helperText(__('jalen-filament-theme::foundation.menus.order_helper')),
                Toggle::make('show')
                    ->label(__('jalen-filament-theme::foundation.menus.show'))
                    ->default(true)
                    ->inline(false),
            ], __('jalen-filament-theme::foundation.menus.row_display'), 2)
            ->toSchema();
    }

    /**
     * 非简体界面语言的标题输入（写入 title_i18n）。
     *
     * @return list<TextInput>
     */
    private static function titleI18nInputs(): array
    {
        $inputs = [];

        foreach (AdminLocale::OPTIONS as $code => $nativeLabel) {
            if ($code === AdminLocale::DEFAULT) {
                continue;
            }

            $inputs[] = TextInput::make("title_i18n.{$code}")
                ->label(__('jalen-filament-theme::foundation.menus.title_locale', ['locale' => $nativeLabel]))
                ->maxLength(50)
                ->helperText(__('jalen-filament-theme::foundation.menus.title_locale_helper'));
        }

        return $inputs;
    }

    private static function parentSelect(): TreeSelect
    {
        return TreeSelect::make('parent_id')
            ->label(__('jalen-filament-theme::foundation.menus.parent'))
            ->treeOptions(function (?AdminMenu $record): array {
                return AdminMenus::constrainActiveModules(AdminMenu::query())
                    ->orderBy('order')
                    ->orderBy('id')
                    ->get()
                    ->when($record?->id, fn ($rows) => $rows->reject(
                        fn (AdminMenu $menu): bool => (int) $menu->id === (int) $record->id
                            || (int) $menu->parent_id === (int) $record->id
                    ))
                    ->map(fn (AdminMenu $menu): array => [
                        'value' => (int) $menu->id,
                        'parent' => ((int) $menu->parent_id) === 0 ? null : (int) $menu->parent_id,
                        'label' => AdminMenuNavigation::label($menu),
                    ])
                    ->values()
                    ->all();
            })
            ->placeholder(__('jalen-filament-theme::foundation.menus.parent_placeholder'))
            ->searchable()
            ->nullable()
            ->dehydrated()
            ->formatStateUsing(fn ($state) => ((int) $state) === 0 ? null : (int) $state)
            ->dehydrateStateUsing(fn ($state) => $state === null || $state === '' ? 0 : (int) $state);
    }

    public static function table(Table $table): Table
    {
        $table = $table
            ->columns([
                TreeColumn::make('title')
                    ->label('标题')
                    ->searchable(),
                TableCopyable::make('uri', '路径')->placeholder('（分组）'),
                TextColumn::make('icon')
                    ->label('图标名')
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('show')->label('显示')->boolean(),
                TextColumn::make('order')->label('排序')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->label('更新时间')->dateTime('Y-m-d H:i')->toggleable(),
            ])
            ->filters([
                TableColumnFilter::equal('show', '显示', [
                    1 => '显示',
                    0 => '隐藏',
                ]),
            ])
            ->reorderable('order')
            ->tree(
                parentColumn: 'parent_id',
                treeColumn: 'title',
                rootValue: 0,
                defaultExpanded: false,
                expandLabel: '展开',
                collapseLabel: '收起',
            )
            ->recordActions([
                EditAction::make()
                    ->iconButton()
                    ->tooltip('编辑')
                    ->authorize(fn ($record): bool => static::canEdit($record)),
            ])
            ->toolbarActions(\Jalen\FilamentTheme\TableToolbar::actions([
                \Filament\Actions\DeleteBulkAction::make()
                    ->label('批量删除')
                    ->authorize(fn (): bool => static::canDeleteAny()),
            ]));

        $table = TableQuickSearch::apply($table, '搜索菜单…');

        return TableColumnFilter::applyLayout($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return AdminMenus::constrainActiveModules(parent::getEloquentQuery()->with('parent'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdminMenus::route('/'),
            'create' => CreateAdminMenu::route('/create'),
            'edit' => EditAdminMenu::route('/{record}/edit'),
        ];
    }
}
