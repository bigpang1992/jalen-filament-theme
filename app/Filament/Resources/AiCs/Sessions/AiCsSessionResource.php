<?php

declare(strict_types=1);

namespace App\Filament\Resources\AiCs\Sessions;

use App\Filament\Concerns\GatesAiCs;
use App\Filament\Resources\AiCs\Sessions\Pages\ListAiCsSessions;
use App\Filament\Resources\AiCs\Sessions\Pages\ViewAiCsSession;
use App\Models\AiCs\AiCsSession;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends resource<AiCsSession>
 */
class AiCsSessionResource extends Resource
{
    use GatesAiCs;

    protected static string $appModule = 'ai_cs';

    protected static string $permissionPrefix = 'ai_cs';

    protected static ?string $model = AiCsSession::class;

    protected static ?string $slug = 'ai-cs/sessions';

    protected static ?int $navigationSort = 4;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedChatBubbleBottomCenterText;
    }

    public static function getNavigationLabel(): string
    {
        return (string) __('admin.nav.ai_cs_sessions');
    }

    public static function getModelLabel(): string
    {
        return (string) __('admin.nav.ai_cs_sessions');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getModelLabel();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('customer');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('ID'),
                TextColumn::make('customer.name')->label(__('admin.ai_cs.customer'))->placeholder(__('admin.ai_cs.guest')),
                TextColumn::make('locale')->label(__('admin.ai_cs.locale')),
                IconColumn::make('needs_human')->label(__('admin.ai_cs.needs_human'))->boolean(),
                TextColumn::make('last_message_at')->label(__('admin.ai_cs.last_message'))->dateTime(),
            ])
            ->defaultSort('id', 'desc')
            ->recordUrl(fn (Model $record): string => static::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAiCsSessions::route('/'),
            'view' => ViewAiCsSession::route('/{record}'),
        ];
    }
}
