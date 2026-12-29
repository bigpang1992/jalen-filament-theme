<?php

namespace App\Filament\Resources\Forum\PropLogs;

use App\Enums\Forum\ForumPropAction;
use App\Enums\Forum\ForumPropEffect;
use App\Filament\Clusters\Forum\ForumPlayCluster;
use App\Filament\Resources\Forum\PropLogs\Pages\ManagePropLogs;
use App\Filament\Support\ForumAdmin;
use App\Filament\Support\ForumExtensionResource;
use App\Filament\Support\ForumPlayAdmin;
use App\Models\Forum\ForumPropLog;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PropLogsResource extends ForumExtensionResource
{
    protected static string $labelKey = 'forum_play.admin_prop_logs';

    protected static ?string $model = ForumPropLog::class;

    protected static ?string $slug = 'forum/prop-logs';

    protected static ?string $cluster = ForumPlayCluster::class;

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['prop', 'thread', 'customer.forumProfile']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ForumAdmin::column('customer.forumProfile.username', 'member')->searchable(),
                ForumPlayAdmin::column('prop.name', 'prop'),
                ForumPlayAdmin::column('effect')->formatStateUsing(fn (string $state): string => ForumPropEffect::tryFrom($state)?->label() ?? $state),
                ForumAdmin::column('action')->badge()->formatStateUsing(fn (string $state): string => ForumPropAction::tryFrom($state)?->label() ?? $state),
                ForumPlayAdmin::column('qty'),
                ForumPlayAdmin::column('cost'),
                ForumAdmin::column('thread.title', 'thread')->limit(24),
                ForumPlayAdmin::column('detail')->limit(30),
                ForumAdmin::column('created_at')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('action')->label(ForumAdmin::label('action'))->options(ForumPropAction::options()),
                SelectFilter::make('effect')->label(ForumPlayAdmin::label('effect'))->options(ForumPropEffect::options()),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManagePropLogs::route('/')];
    }
}
