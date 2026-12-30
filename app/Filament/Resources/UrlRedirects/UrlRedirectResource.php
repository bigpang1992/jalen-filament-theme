<?php

namespace App\Filament\Resources\UrlRedirects;

use App\Filament\Resources\UrlRedirects\Pages\ManageUrlRedirects;
use App\Models\UrlRedirect;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use UnitEnum;

/**
 * 后台 301 重定向规则管理资源（url_redirects）。
 *
 * @extends resource<UrlRedirect>
 */
class UrlRedirectResource extends Resource
{
    protected static ?string $model = UrlRedirect::class;

    protected static ?string $slug = 'url-redirects';

    protected static ?string $recordTitleAttribute = 'from_path';

    protected static ?int $navigationSort = 107;

    public static function canAccess(): bool
    {
        $user = FoundationConfig::authUser();

        return $user instanceof AdminUser && $user->hasPermission('settings.manage');
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedArrowPathRoundedSquare;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return (string) __('admin.group.system');
    }

    public static function getNavigationLabel(): string
    {
        return '301 重定向';
    }

    public static function getModelLabel(): string
    {
        return '301 重定向';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('from_path')
                ->label('旧路径 (from_path)')
                ->placeholder('/old-path')
                ->helperText('自动转为小写并去掉尾斜杠，无需包含域名或语言前缀。')
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true)
                ->different('to_path')
                ->dehydrateStateUsing(static fn (?string $state): string => UrlRedirect::normalize((string) $state)),
            TextInput::make('to_path')
                ->label('目标路径 (to_path)')
                ->placeholder('/new-path')
                ->helperText('规范目标路径，自动转为小写并去掉尾斜杠。')
                ->required()
                ->maxLength(255)
                ->dehydrateStateUsing(static fn (?string $state): string => UrlRedirect::normalize((string) $state)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('from_path')
                    ->label('旧路径')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('to_path')
                    ->label('目标路径')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('hits')
                    ->label('命中次数')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('更新时间')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->defaultSort('hits', 'desc')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUrlRedirects::route('/'),
        ];
    }
}
