<?php

namespace Jalen\FilamentTheme\Foundation\Resources\Users;

use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Jalen\FilamentTheme\Foundation\Concerns\ConfiguresAdminForm;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;
use Jalen\FilamentTheme\Foundation\Concerns\TranslatesAdminLabels;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Resources\Users\Pages\CreateUser;
use Jalen\FilamentTheme\Foundation\Resources\Users\Pages\EditUser;
use Jalen\FilamentTheme\Foundation\Resources\Users\Pages\ListUsers;
use Jalen\FilamentTheme\Foundation\Rules\StrongPassword;
use Jalen\FilamentTheme\TableToolbar;

/**
 * 前台会员精简 CRUD（users 表）：昵称 / 邮箱 / 密码。
 *
 * 不含电商/品牌等业务字段；模型类可由 FoundationConfig / 配置覆盖。
 */
class UserResource extends Resource
{
    use ConfiguresAdminForm;
    use HasResourcePermissions;
    use TranslatesAdminLabels;

    protected static string $permissionPrefix = 'users';

    protected static string $adminLabelKey = 'users';

    protected static string $adminGroupKey = 'members';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 70;

    protected static bool $shouldRegisterNavigation = false;

    public static function getModel(): string
    {
        return FoundationConfig::frontUserModel();
    }

    public static function form(Schema $schema): Schema
    {
        return self::adminForm($schema, [
            Section::make('会员信息')
                ->compact()
                ->columns([
                    'default' => 1,
                    'md' => 2,
                ])
                ->schema([
                    TextInput::make('name')
                        ->label('昵称')
                        ->required()
                        ->maxLength(100),
                    TextInput::make('email')
                        ->label('邮箱')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                    TextInput::make('password')
                        ->label('密码')
                        ->password()
                        ->revealable()
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->rule(new StrongPassword())
                        ->helperText('编辑时留空不改密码'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')->label('ID')->sortable(),
                TextColumn::make('name')->label('昵称')->searchable()->sortable(),
                TextColumn::make('email')->label('邮箱')->searchable(),
                TextColumn::make('created_at')->label('注册时间')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->authorize(fn ($record): bool => static::canEdit($record)),
            ])
            ->toolbarActions(TableToolbar::actions([
                \Filament\Actions\DeleteBulkAction::make()
                    ->label('批量删除')
                    ->authorize(fn (): bool => static::canDeleteAny()),
            ], TableToolbar::createAction('新建会员')));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
