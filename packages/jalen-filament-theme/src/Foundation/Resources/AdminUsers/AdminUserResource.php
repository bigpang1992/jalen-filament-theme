<?php

namespace Jalen\FilamentTheme\Foundation\Resources\AdminUsers;

use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Jalen\FilamentTheme\AvatarProviders\InitialsAvatarProvider;
use Jalen\FilamentTheme\Foundation\Concerns\ConfiguresAdminForm;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;
use Jalen\FilamentTheme\Foundation\Concerns\TranslatesAdminLabels;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Resources\AdminUsers\Pages\CreateAdminUser;
use Jalen\FilamentTheme\Foundation\Resources\AdminUsers\Pages\EditAdminUser;
use Jalen\FilamentTheme\Foundation\Resources\AdminUsers\Pages\ListAdminUsers;
use Jalen\FilamentTheme\Foundation\Rules\StrongPassword;
use Jalen\FilamentTheme\ImageUpload;
use Jalen\FilamentTheme\JalenForm;
use Jalen\FilamentTheme\Support\AdminUpload;

/**
 * 管理员管理：账号 CRUD + 角色绑定。
 *
 * 安全约束：
 * - 不能删除自己
 * - 超级管理员账号不可删除，且只有超级管理员能编辑
 * - 非超级管理员不能分配 / 创建 administrator 角色（服务端二次校验）
 */
class AdminUserResource extends Resource
{
    use ConfiguresAdminForm;
    use HasResourcePermissions;
    use TranslatesAdminLabels;

    protected static string $permissionPrefix = 'admins';

    protected static string $adminLabelKey = 'admins';

    protected static string $adminGroupKey = 'rbac';

    protected static ?string $model = AdminUser::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $recordTitleAttribute = 'username';

    protected static ?int $navigationSort = 80;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return JalenForm::schema($schema, [
            JalenForm::fieldset('账号信息', [
                    AdminUpload::applyImageLimits(
                        ImageUpload::style(
                            FileUpload::make('avatar')
                                ->label('头像')
                                ->disk('public')
                                ->directory('avatars/admin')
                                ->visibility('public')
                                ->nullable()
                                ->columnSpanFull(),
                            ImageUpload::VARIANT_SQUARE
                        ),
                        2048
                    ),
                    TextInput::make('username')
                        ->label('用户名')
                        ->required()
                        ->maxLength(50)
                        ->alphaDash()
                        ->unique(ignoreRecord: true),
                    TextInput::make('name')
                        ->label('姓名')
                        ->maxLength(50),
                    TextInput::make('password')
                        ->label('密码')
                        ->password()
                        ->revealable()
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->rule(new StrongPassword())
                        ->helperText('编辑时留空不改密码'),
            ]),
            JalenForm::fieldset('角色分配', [
                Select::make('roles')
                    ->label('角色')
                    ->relationship(
                        'roles',
                        'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query->when(
                            ! auth(\Jalen\FilamentTheme\Foundation\FoundationConfig::$guard)->user()?->isSuperAdmin(),
                            fn (Builder $query): Builder => $query->where('slug', '!=', 'administrator'),
                        ),
                    )
                    ->multiple()
                    ->preload()
                    ->required()
                    ->helperText('超级管理员角色仅超级管理员可分配')
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->columns([
                TextColumn::make('id')->label('ID')->sortable(),
                ImageColumn::make('avatar')
                    ->label('头像')
                    ->disk('public')
                    ->circular()
                    ->height(36)
                    ->defaultImageUrl(fn (AdminUser $record): string => app(InitialsAvatarProvider::class)->get($record)),
                TextColumn::make('username')->label('用户名')->searchable(),
                TextColumn::make('name')->label('姓名')->searchable(),
                TextColumn::make('roles.name')
                    ->label('角色')
                    ->badge()
                    ->separator('、'),
                TextColumn::make('created_at')->label('创建时间')->dateTime('Y-m-d H:i')->sortable(),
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
            ], \Jalen\FilamentTheme\TableToolbar::createAction('新建管理员')));
    }

    /**
     * 非超级管理员不能编辑超级管理员账号（防止改密接管）。
     */
    public static function canEdit(Model $record): bool
    {
        $actor = auth(\Jalen\FilamentTheme\Foundation\FoundationConfig::$guard)->user();

        if (! $actor?->hasPermission('admins.update')) {
            return false;
        }

        if ($record instanceof AdminUser && $record->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            return false;
        }

        return true;
    }

    /**
     * 禁止删除自己与超级管理员账号。
     */
    public static function canDelete(Model $record): bool
    {
        $actor = auth(\Jalen\FilamentTheme\Foundation\FoundationConfig::$guard)->user();

        if (! $actor?->hasPermission('admins.delete')) {
            return false;
        }

        if (! $record instanceof AdminUser) {
            return true;
        }

        if ($record->id === $actor->id) {
            return false;
        }

        return ! $record->isSuperAdmin();
    }

    /**
     * 保存前校验：非超级管理员提交 administrator 角色时直接拒绝，避免角色先落库再回滚。
     *
     * @param  array<string, mixed>  $data
     */
    public static function assertRolesAssignable(array $data): void
    {
        $actor = auth(\Jalen\FilamentTheme\Foundation\FoundationConfig::$guard)->user();

        if (! $actor instanceof AdminUser || $actor->isSuperAdmin()) {
            return;
        }

        $roles = $data['roles'] ?? [];
        $ids = array_values(array_filter(array_map('intval', is_array($roles) ? $roles : [$roles])));
        if ($ids === []) {
            return;
        }

        $superAdminRoleId = AdminRole::query()->where('slug', 'administrator')->value('id');
        if ($superAdminRoleId && in_array((int) $superAdminRoleId, $ids, true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'data.roles' => '只有超级管理员可以分配 administrator 角色。',
            ]);
        }
    }

    /**
     * 服务端二次校验：非超级管理员不能把 administrator 角色分配给任何账号。
     *
     * 用于防止绕过表单角色选项过滤（伪造请求）的越权提权。
     */
    public static function guardSuperAdminRole(AdminUser $record): void
    {
        $actor = auth(\Jalen\FilamentTheme\Foundation\FoundationConfig::$guard)->user();

        if ($actor?->isSuperAdmin()) {
            return;
        }

        $superAdminRoleId = AdminRole::query()->where('slug', 'administrator')->value('id');

        if (! $superAdminRoleId) {
            return;
        }

        $assigned = $record->roles()->where('admin_roles.id', $superAdminRoleId)->exists();

        if (! $assigned) {
            return;
        }

        $record->roles()->detach($superAdminRoleId);

        Notification::make()
            ->title('已阻止越权操作')
            ->body('只有超级管理员可以分配 administrator 角色。')
            ->danger()
            ->send();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdminUsers::route('/'),
            'create' => CreateAdminUser::route('/create'),
            'edit' => EditAdminUser::route('/{record}/edit'),
        ];
    }
}
