<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders\RelationManagers;

use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Filament\Support\ForumCommerceAdmin;
use App\Models\Shop\Order;
use App\Support\AppModules;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DeliveriesRelationManager extends RelationManager
{
    protected static string $relationship = 'digitalDeliveries';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return AppModules::hasForum() && $ownerRecord instanceof Order && $ownerRecord->fulfilled_at !== null;
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return ForumCommerceAdmin::label('deliveries');
    }

    protected static function getModelLabel(): ?string
    {
        return ForumCommerceAdmin::label('deliveries');
    }

    protected static function getPluralModelLabel(): ?string
    {
        return ForumCommerceAdmin::label('deliveries');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns(ForumCommerceAdmin::deliveryColumns())
            ->recordActions([
                ForumCommerceAdmin::retryDeliveryAction(fn (): bool => OrderResource::canEdit($this->getOwnerRecord())),
            ]);
    }
}
