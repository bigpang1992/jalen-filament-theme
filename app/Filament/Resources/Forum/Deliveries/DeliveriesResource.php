<?php

declare(strict_types=1);

namespace App\Filament\Resources\Forum\Deliveries;

use App\Enums\ProductKind;
use App\Enums\Shop\DeliveryStatus;
use App\Filament\Clusters\Forum\ForumCommerceCluster;
use App\Filament\Resources\Forum\Deliveries\Pages\ManageDeliveries;
use App\Filament\Support\ForumCommerceAdmin;
use App\Filament\Support\ForumExtensionResource;
use App\Models\Shop\ShopDigitalDelivery;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DeliveriesResource extends ForumExtensionResource
{
    protected static string $labelKey = 'forum_commerce.deliveries';

    protected static ?string $model = ShopDigitalDelivery::class;

    protected static ?string $slug = 'forum/deliveries';

    protected static ?string $cluster = ForumCommerceCluster::class;

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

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

    public static function getNavigationBadge(): ?string
    {
        $count = once(fn (): int => ShopDigitalDelivery::query()->failed()->count());

        return $count > 0 ? (string) $count : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->select(array_map(
                fn (string $column): string => 'shop_digital_deliveries.'.$column,
                ['id', 'order_id', 'order_item_id', 'customer_id', 'product_id', 'kind', 'title', 'status', 'error', 'attempts', 'viewed_at', 'revoked_at', 'created_at'],
            ))
            ->with(['order:id,number', 'customer.forumProfile']);
    }

    public static function table(Table $table): Table
    {
        $kinds = [];
        foreach ([ProductKind::Virtual, ProductKind::Membership, ProductKind::PaidThread] as $kind) {
            $kinds[$kind->value] = $kind->getLabel();
        }

        return $table
            ->columns([
                ForumCommerceAdmin::column('order.number', 'order')->searchable(),
                ForumCommerceAdmin::column('customer.forumProfile.username', 'buyer')->searchable(),
                ...ForumCommerceAdmin::deliveryColumns(),
                ForumCommerceAdmin::column('created_at')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(ForumCommerceAdmin::label('col_status'))->options(DeliveryStatus::class),
                SelectFilter::make('kind')->label(ForumCommerceAdmin::label('col_kind'))->options($kinds),
                TernaryFilter::make('revoked_at')->label(ForumCommerceAdmin::label('col_revoked_at'))->nullable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([ForumCommerceAdmin::retryDeliveryAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDeliveries::route('/')];
    }
}
