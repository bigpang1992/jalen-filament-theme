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
 * 前台会员骨架（users 表）：昵称 / 邮箱 / 密码。
 *
 * 列以 database/migrations/0001_01_01_000000_create_users_table.php 为准：
 * id、name、email、email_verified_at、password、remember_token、timestamps。
 * 默认模型 App\Models\User 的 fillable 只有 name / email / password。
 * 表单只写这三个字段；email_verified_at 与 remember_token 由认证流程维护。
 * 不在这里增加未迁移的业务列（头像、手机号、等级、品牌等需先有迁移再接入）。
 *
 * 模型类可由 jalen-foundation.front_user_model 或 FoundationConfig::$frontUserModel 覆盖；
 * 类不存在时 FoundationRegistrar 不注册本 Resource。侧栏「会员」来自菜单基线，
 * 本 Resource 的导航默认关闭，仪表盘快捷入口仍可打开列表。
 * 列表无记录时的空态文案在 table()。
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
                ->description('只维护 users 表已有字段：昵称、邮箱、密码。邮箱验证与记住登录由认证流程写入。')
                ->compact()
                ->columns([
                    'default' => 1,
                    'md' => 2,
                ])
                ->schema([
                    TextInput::make('name')
                        ->label('昵称')
                        ->placeholder('例如：林晓')
                        ->required()
                        ->maxLength(100),
                    TextInput::make('email')
                        ->label('邮箱')
                        ->placeholder('name@example.com')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                    TextInput::make('password')
                        ->label('密码')
                        ->placeholder(fn (string $operation): string => $operation === 'create' ? '至少 8 位' : '留空则不修改')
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
            ->emptyStateHeading('还没有会员')
            ->emptyStateDescription('列表读取 users 表。可用工具栏「新建会员」写入昵称、邮箱和密码，或等前台注册后再查看。')
            ->emptyStateIcon(Heroicon::OutlinedUsers)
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
