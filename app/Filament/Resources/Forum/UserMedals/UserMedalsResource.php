<?php

namespace App\Filament\Resources\Forum\UserMedals;

use App\Filament\Clusters\Forum\ForumPlayCluster;
use App\Filament\Resources\Forum\UserMedals\Pages\ManageUserMedals;
use App\Filament\Support\ForumAdmin;
use App\Filament\Support\ForumExtensionResource;
use App\Filament\Support\ForumPlayAdmin;
use App\Models\Forum\ForumMedal;
use App\Models\Forum\ForumUserMedal;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class UserMedalsResource extends ForumExtensionResource
{
    protected static string $labelKey = 'forum_play.admin_user_medals';

    protected static ?string $model = ForumUserMedal::class;

    protected static ?string $slug = 'forum/user-medals';

    protected static ?string $cluster = ForumPlayCluster::class;

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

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
        return parent::getEloquentQuery()->with(['medal', 'customer.forumProfile']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ForumAdmin::column('customer.forumProfile.username', 'member')->searchable(),
                ForumPlayAdmin::column('medal.name', 'medal')->searchable(),
                ForumPlayAdmin::column('admin_id', 'source')->placeholder(ForumPlayAdmin::label('source_auto'))
                    ->formatStateUsing(fn ($state): string => ForumAdmin::label('admin_operator').' #'.$state),
                ForumPlayAdmin::column('note')->limit(30),
                ForumPlayAdmin::column('created_at', 'granted_at')->dateTime('Y-m-d H:i')->sortable(),
                ForumPlayAdmin::column('revoked_at')->dateTime('Y-m-d H:i')->color('danger'),
            ])
            ->filters([
                SelectFilter::make('medal_id')->label(ForumPlayAdmin::label('medal'))
                    ->options(fn (): array => ForumMedal::query()->orderBy('sort')->limit(500)->pluck('name', 'id')->all()),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([ForumPlayAdmin::revokeMedalAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUserMedals::route('/')];
    }
}
