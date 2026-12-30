<?php

declare(strict_types=1);

namespace App\Filament\Resources\UrlRedirects;

use App\Filament\Resources\UrlRedirects\Pages\ManageUrlRedirects;
use App\Models\UrlRedirect;
use BackedEnum;
use Closure;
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
use Illuminate\Database\Eloquent\Model;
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

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function canCreate(): bool
    {
        return static::canAccess();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canAccess();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canAccess();
    }

    public static function canDeleteAny(): bool
    {
        return static::canAccess();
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
                ->helperText('规范相对路径（如 /old-path），无需包含域名或语言前缀。')
                ->required()
                ->maxLength(255)
                ->rule(static fn (?Model $record, $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($record, $get): void {
                    $raw = trim((string) $value);
                    if (preg_match('#^https?://#i', $raw) === 1 || str_contains($raw, '?') || str_contains($raw, '#') || str_contains($raw, '\\')) {
                        $fail('只能填写站内相对路径，不能包含协议、域名、查询参数或锚点。');

                        return;
                    }
                    $from = UrlRedirect::normalize($raw);
                    $to = UrlRedirect::normalize((string) $get('to_path'));
                    if ($from === '/') {
                        $fail('旧路径不能为根路径 /。');

                        return;
                    }
                    $exists = UrlRedirect::query()
                        ->when($record instanceof Model, static fn ($q) => $q->whereKeyNot($record->getKey()))
                        ->where('from_path', $from)
                        ->exists();
                    if ($exists) {
                        $fail('该旧路径已存在重定向规则。');

                        return;
                    }
                    if ($to !== '' && $to !== '/' && ($from === $to || UrlRedirect::hasCycle($from, $to, $record instanceof Model ? (int) $record->getKey() : null))) {
                        $fail('重定向目标会导致自环或循环跳转。');
                    }
                })
                ->dehydrateStateUsing(static fn (?string $state): string => UrlRedirect::normalize((string) $state)),
            TextInput::make('to_path')
                ->label('目标路径 (to_path)')
                ->placeholder('/new-path')
                ->helperText('规范站内目标路径，自动转为小写并去掉尾斜杠。')
                ->required()
                ->maxLength(255)
                ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                    $raw = trim((string) $value);
                    if (preg_match('#^https?://#i', $raw) === 1 || str_starts_with($raw, '//') || str_contains($raw, '?') || str_contains($raw, '#') || str_contains($raw, '\\')) {
                        $fail('目标路径只能是站内相对路径（如 /new-path）。');
                    }
                })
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
