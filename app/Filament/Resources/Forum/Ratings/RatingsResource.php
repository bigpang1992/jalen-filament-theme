<?php

namespace App\Filament\Resources\Forum\Ratings;

use App\Filament\Clusters\Forum\ForumPlayCluster;
use App\Filament\Resources\Forum\Ratings\Pages\ManageRatings;
use App\Filament\Support\ForumAdmin;
use App\Filament\Support\ForumExtensionResource;
use App\Filament\Support\ForumPlayAdmin;
use App\Models\Forum\ForumRating;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RatingsResource extends ForumExtensionResource
{
    protected static string $labelKey = 'forum_play.admin_ratings';

    protected static ?string $model = ForumRating::class;

    protected static ?string $slug = 'forum/ratings';

    protected static ?string $cluster = ForumPlayCluster::class;

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandThumbUp;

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
        return parent::getEloquentQuery()->with([
            'post:id,thread_id,customer_id,floor',
            'post.thread:id,title',
            'post.author.forumProfile',
            'customer.forumProfile',
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ForumAdmin::column('post.thread.title', 'thread')->limit(30)->searchable(),
                ForumAdmin::column('post.floor', 'floor'),
                ForumAdmin::column('post.author.forumProfile.username', 'author'),
                ForumPlayAdmin::column('customer.forumProfile.username', 'rater')->searchable(),
                ForumPlayAdmin::column('score')->sortable(),
                ForumAdmin::column('reason')->limit(40),
                ForumAdmin::column('created_at')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageRatings::route('/')];
    }
}
