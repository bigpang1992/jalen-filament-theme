<?php

namespace App\Filament\Resources\Forum\Purchases;

use App\Filament\Clusters\Forum\ForumCommerceCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Forum\Purchases\Pages\ManageForumPurchases;
use App\Filament\Support\ForumAdmin;
use App\Filament\Support\ForumCommerceAdmin;
use App\Models\Forum\ForumThreadPurchase;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ForumPurchaseResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'forum';

    protected static string $appNavKey = 'forum_purchases';

    protected static string $permissionPrefix = 'forum';

    protected static ?string $model = ForumThreadPurchase::class;

    protected static ?string $slug = 'forum/purchases';

    protected static ?string $cluster = ForumCommerceCluster::class;

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLockOpen;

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
        return parent::getEloquentQuery()->with(['thread', 'order', 'customer.forumProfile', 'author.forumProfile']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ForumAdmin::column('thread.title', 'thread')->limit(30)->searchable(),
                ForumAdmin::column('customer.forumProfile.username', 'buyer')->searchable(),
                ForumAdmin::column('author.forumProfile.username', 'author'),
                ForumAdmin::column('order.number', 'order')->searchable(),
                ForumAdmin::column('amount')->numeric(2)->sortable(),
                ForumAdmin::column('author_share')->numeric(2),
                ForumAdmin::column('created_at')->dateTime('Y-m-d H:i')->sortable(),
                ForumAdmin::column('revoked_at')->dateTime('Y-m-d H:i'),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions(ForumCommerceAdmin::threadActions());
    }

    public static function getPages(): array
    {
        return ['index' => ManageForumPurchases::route('/')];
    }
}
